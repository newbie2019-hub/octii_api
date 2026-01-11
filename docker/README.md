# Upload Configuration

This directory contains custom configuration files to support large file uploads (up to 200MB) for the deck import feature.

## Files

### PHP Configuration (`php/uploads.ini`)
Custom PHP settings that override the default limits:
- `post_max_size`: 200M
- `upload_max_filesize`: 200M
- `max_execution_time`: 300 seconds
- `memory_limit`: 512M

### Nginx Configuration (`nginx/uploads.conf`)
Nginx settings for large uploads (use in production if deploying with Nginx):
- `client_max_body_size`: 200M
- Increased timeouts for large file processing

## Development (Laravel Sail)

The `compose.yaml` file is already configured to mount the PHP ini file. After making changes:

```bash
# Restart the containers
sail down
sail up -d

# Verify PHP settings
sail php -i | grep upload_max_filesize
sail php -i | grep post_max_size
```

## Production Deployment

### Apache
The `.htaccess` file in the `public` directory is already configured with the necessary PHP settings.

### Nginx
1. Include the `docker/nginx/uploads.conf` in your Nginx server block:
   ```nginx
   server {
       # ... other config
       include /path/to/project/docker/nginx/uploads.conf;
   }
   ```

2. Or add the settings directly to your server block.

3. Restart Nginx:
   ```bash
   sudo systemctl restart nginx
   ```

### PHP-FPM (Production)
If using PHP-FPM, add these settings to your `php.ini` or create a custom ini file:
```bash
# Location varies by system, common locations:
# /etc/php/8.5/fpm/conf.d/99-uploads.ini
# /etc/php.ini.d/uploads.ini

sudo cp docker/php/uploads.ini /etc/php/8.5/fpm/conf.d/99-uploads.ini
sudo systemctl restart php8.5-fpm
```

## Troubleshooting

### Still getting "POST data is too large" error?

1. **Check all PHP configurations:**
   ```bash
   php -i | grep -E "upload_max_filesize|post_max_size|max_execution_time|memory_limit"
   ```

2. **Web server limits:** Ensure your web server (Nginx/Apache) also has the correct limits set.

3. **Proxy/Load Balancer:** If behind a proxy (e.g., Cloudflare, AWS ALB), check their upload limits too.

4. **Laravel Queue:** For very large files, consider using chunked uploads or processing via queue:
   ```php
   // In ImportController, dispatch to queue
   ImportDeckJob::dispatch($file)->onQueue('imports');
   ```

## Testing

Test the upload limit:
```bash
# Create a test file (190MB)
dd if=/dev/zero of=test.txt bs=1M count=190

# Upload via API
curl -X POST http://localhost/api/import \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "file=@test.txt" \
  -F "name=Test Deck"
```

