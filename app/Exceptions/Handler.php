<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    
    protected $levels = [
        
    ];

    
    protected $dontReport = [
        
    ];

    
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'key',
        'secret',
        'token',
        'app_key',
        'app_secret',
        'private_key',
        'credentials',
    ];

    
    public function render($request, Throwable $e): Response
    {
        if ($e instanceof ModelNotFoundException) {
            abort(404, class_basename($e->getModel()).' not found.');
        }

        if ($request->header('X-Inertia')
            && $request->routeIs('application.deploy', 'application.deployments.show')
            && ! $e instanceof ValidationException
            && ! $e instanceof AuthenticationException
            && ! $e instanceof AuthorizationException
            && (! $e instanceof HttpExceptionInterface || $e->getStatusCode() >= 500)) {
            return $this->deploymentError($request, $e);
        }

        if ($e instanceof SSHError) {
            if ($request->header('X-Inertia')) {
                return back()->with('error', $e->getLog()?->getContent(30) ?? $e->getMessage());
            }

            return response()->json(['error' => $e->getLog()?->getContent(30) ?? $e->getMessage()], 500);
        }

        if ($e instanceof AuthorizationException) {
            if ($request->header('X-Inertia')) {
                return back()->with('error', 'You don\'t have permission to perform this action.');
            }
        }

        if ($e instanceof AppError) {
            if ($request->header('X-Inertia')) {
                return back()->with('error', $e->getMessage());
            }

            return response()->json(['error' => $e->getMessage()], 500);
        }

        if ($this->shouldRenderGenericError($e)) {
            $message = 'Something went wrong on our end. Please try again, and contact support if the problem continues.';

            if ($request->header('X-Inertia')) {
                return back()->with('error', $message);
            }

            return response()->json(['error' => $message], 500);
        }

        return parent::render($request, $e);
    }

    
    private function deploymentError(Request $request, Throwable $e): Response
    {
        $step = Context::getHidden('deployment_step', $request->isMethod('GET') ? 'Loading deployment details' : 'Preparing the deployment');
        $reason = match (true) {
            $e instanceof DeploymentScriptIsEmptyException => 'The deployment script is empty.',
            $e instanceof SourceControlIsNotConnected => 'Source control authentication failed. Reconnect the provider.',
            $e instanceof RepositoryPermissionDenied => 'The provider denied repository access. Check repository permissions.',
            $e instanceof RepositoryNotFound => 'Repository or branch not found. Check the repository, branch and provider access.',
            $e instanceof ConnectionException => 'Could not connect to the external service.',
            $e instanceof RequestException => 'The external service returned HTTP '.$e->response->status().'.',
            $e instanceof QueryException => 'The database rejected the operation (SQLSTATE '.$e->getCode().').',
            $e instanceof SSHError => 'The SSH operation failed.',
            default => str_contains($e::class, '@anonymous') ? 'Unexpected panel error.' : 'Panel error ('.class_basename($e).').',
        };

        if ($e instanceof DeploymentScriptIsEmptyException || $e instanceof RepositoryNotFound || $e instanceof RepositoryPermissionDenied || $e instanceof SourceControlIsNotConnected) {
            return new JsonResponse(['deployment_error' => "{$step} failed. {$reason}"], 422);
        }

        $reference = (string) Str::ulid();
        Log::error('Deployment request failed', [
            'reference' => $reference,
            'step' => $step,
            'exception_type' => $e::class,
            'source' => basename($e->getFile()).':'.$e->getLine(),
            'server_id' => $request->route()->originalParameter('server'),
            'site_id' => $request->route()->originalParameter('site'),
        ]);

        return new JsonResponse(['deployment_error' => "{$step} failed. {$reason} Log reference: {$reference}"], 500);
    }

    private function shouldRenderGenericError(Throwable $e): bool
    {
        if (config('app.debug')) {
            return false;
        }

        return ! $e instanceof HttpExceptionInterface
            && ! $e instanceof ValidationException
            && ! $e instanceof AuthenticationException;
    }
}
