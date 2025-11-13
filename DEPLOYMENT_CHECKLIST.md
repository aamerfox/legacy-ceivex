# Quick Deployment Checklist

Use this checklist for every deployment to ensure nothing is missed.

## Pre-Deployment

- [ ] **Backup Production Database**
  ```bash
  mysqldump -u username -p web_database > backups/web_backup_$(date +%Y%m%d_%H%M%S).sql
  mysqldump -u username -p traccar_database > backups/traccar_backup_$(date +%Y%m%d_%H%M%S).sql
  ```

- [ ] **Backup .env File**
  ```bash
  cp .env .env.backup.$(date +%Y%m%d_%H%M%S)
  ```

- [ ] **Backup Uploaded Files** (if any in storage/app)
  ```bash
  tar -czf storage_backup_$(date +%Y%m%d_%H%M%S).tar.gz storage/app/*
  ```

- [ ] **Verify Git Status** - Check what will be deployed
  ```bash
  git log origin/main..HEAD  # See commits to be deployed
  ```

## Deployment

- [ ] **Pull Latest Code**
  ```bash
  git pull origin main
  ```

- [ ] **Install Dependencies**
  ```bash
  composer install --no-dev --optimize-autoloader
  npm install --production
  npm install --prefix socket --production
  ```

- [ ] **Run Migrations** (only new migrations will run)
  ```bash
  php artisan migrate:status  # Check status first
  php artisan migrate --force
  ```

- [ ] **Clear Caches**
  ```bash
  php artisan cache:clear
  php artisan config:clear
  php artisan route:clear
  php artisan view:clear
  ```

- [ ] **Rebuild Caches**
  ```bash
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  ```

- [ ] **Set Permissions**
  ```bash
  chmod -R 775 storage bootstrap/cache
  ```

- [ ] **Restart Services**
  ```bash
  php artisan queue:restart
  # Restart PHP-FPM, web server if needed
  ```

## Post-Deployment

- [ ] **Verify Application Works**
  - [ ] Check homepage loads
  - [ ] Test login functionality
  - [ ] Verify API endpoints (if applicable)
  - [ ] Check critical user flows

- [ ] **Monitor Logs**
  ```bash
  tail -f storage/logs/laravel.log
  ```

- [ ] **Check Error Tracking** (if using Bugsnag/similar)

## Rollback Plan (if needed)

- [ ] **Revert Code**
  ```bash
  git log --oneline  # Find previous commit
  git checkout <commit-hash>
  ```

- [ ] **Restore Database**
  ```bash
  mysql -u username -p web_database < backups/web_backup_TIMESTAMP.sql
  mysql -u username -p traccar_database < backups/traccar_backup_TIMESTAMP.sql
  ```

- [ ] **Restore .env**
  ```bash
  cp .env.backup.TIMESTAMP .env
  ```

- [ ] **Clear Caches Again**
  ```bash
  php artisan cache:clear
  php artisan config:clear
  ```

## Important Notes

⚠️ **NEVER** run these commands on production:
- `php artisan migrate:fresh` (drops all tables)
- `php artisan migrate:refresh` (rolls back all migrations)
- `php artisan db:seed` (unless specifically needed)
- `composer install --dev` (includes dev dependencies)

✅ **ALWAYS** preserve:
- `.env` file (contains production credentials)
- Database data
- `storage/app` files (user uploads)
- `storage/logs` (log history)

