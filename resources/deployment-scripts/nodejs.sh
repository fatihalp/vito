cd "$SITE_PATH"

git pull --ff-only origin "$BRANCH"

npm ci

npm run build

sudo supervisorctl restart all

echo "✅ Deployment completed successfully!"
