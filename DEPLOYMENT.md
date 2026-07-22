# Deployment Guide for demo.peshoj.com (CloudPanel with Nginx)

## Prerequisites on Server

1. CloudPanel installed and running (with Nginx + Varnish)
2. Docker and Docker Compose installed
3. Access to CloudPanel admin interface

## Important: CloudPanel Architecture

Your CloudPanel uses:

- **Port 80/443**: Nginx → Varnish → Backend
- **Port 8080**: CloudPanel's backend Nginx (already in use)
- **Port 8081**: Laravel Backend (your Docker container)
- **Port 3000**: Next.js Frontend (your Docker container)

CloudPanel's Nginx will route directly to your containers (no extra Nginx needed).

## Step 1: Create Site in CloudPanel

1. Log into CloudPanel web interface
2. Go to **Sites** → **Add Site**
3. Configure:
   - **Domain**: demo.peshoj.com
   - **App Type**: Generic (or PHP - doesn't matter, we'll override it)
   - Enable **SSL/HTTPS**
4. CloudPanel will automatically provision SSL certificate

## Step 2: Edit Vhost to Proxy to Docker

### Option A: Using CloudPanel Web Interface (Recommended)

After site creation:

1. Go to **Sites** → **demo.peshoj.com** → **Vhost**
2. **Replace the entire first server block** (port 80/443) with:

### Option B: Direct File Edit on Server

```bash
# 1. SSH into server and find the vhost file
ssh user@your-server
ls -la /etc/nginx/sites-enabled/demo.peshoj.com.conf

# 2. Edit the file
sudo nano /etc/nginx/sites-enabled/demo.peshoj.com.conf

# 3. Test and reload
sudo nginx -t && sudo systemctl reload nginx
```

**Nginx Configuration (same for both options):**

```nginx
server {
  listen 80;
  listen [::]:80;
  listen 443 quic;
  listen 443 ssl;
  listen [::]:443 quic;
  listen [::]:443 ssl;
  http2 on;
  http3 off;
  {{ssl_certificate_key}}
  {{ssl_certificate}}
  server_name demo.peshoj.com;

  {{nginx_access_log}}
  {{nginx_error_log}}

  # Force HTTPS
  if ($scheme != "https") {
    rewrite ^ https://$host$request_uri permanent;
  }

  location ~ /.well-known {
    auth_basic off;
    allow all;
  }

  # Laravel API routes
  location /api {
    proxy_pass http://127.0.0.1:8081;
    proxy_http_version 1.1;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_buffering off;
  }

  # Sanctum CSRF cookie
  location /sanctum/csrf-cookie {
    proxy_pass http://127.0.0.1:8081;
    proxy_http_version 1.1;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
  }

  # Laravel storage
  location /storage {
    proxy_pass http://127.0.0.1:8081;
    proxy_http_version 1.1;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
  }

  # Next.js frontend (everything else)
  location / {
    proxy_pass http://127.0.0.1:3000;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection 'upgrade';
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_cache_bypass $http_upgrade;
  }
}
```

3. **Delete the second server block** (port 8080) - we don't need it
4. Save the vhost config

**Note:** If editing directly on server, replace CloudPanel placeholders:
- `{{ssl_certificate_key}}` → `ssl_certificate_key /etc/letsencrypt/live/demo.peshoj.com/privkey.pem;`
- `{{ssl_certificate}}` → `ssl_certificate /etc/letsencrypt/live/demo.peshoj.com/fullchain.pem;`
- `{{nginx_access_log}}` → `access_log /home/cloudpanel/htdocs/demo.peshoj.com/logs/access.log;`
- `{{nginx_error_log}}` → `error_log /home/cloudpanel/htdocs/demo.peshoj.com/logs/error.log;`

## Step 3: Upload Project to Server

```bash
# On your local machine - upload to server
rsync -avz --exclude 'node_modules' --exclude 'vendor' --exclude '.git' \
  . user@your-server:/var/www/price-comparison/

# Or use git on the server
ssh user@your-server
cd /var/www
git clone <your-repo> price-comparison
cd price-comparison
```

## Step 3: Configure Environment

```bash
# On the server
cd /var/www/price-comparison

# Copy and edit production environment file
cp .env.prod .env.prod.local
nano .env.prod.local

# Generate secure passwords:
# - DB_PASSWORD
# - MYSQL_ROOT_PASSWORD
# - MEILISEARCH_KEY
# - SCRAPER_SECRET (shared between the scraper and backend containers)

# Create backend .env
cd backend
cp .env.example .env
nano .env

# Update these values:
# APP_ENV=production
# APP_DEBUG=false
# APP_URL=https://demo.peshoj.com
# FRONTEND_URL=https://demo.peshoj.com
# DB_PASSWORD=<same as in .env.prod.local>
# MEILISEARCH_KEY=<same as in .env.prod.local>
```

## Step 4: Build and Start Containers

```bash
cd /var/www/price-comparison

# Build the images
docker-compose -f docker-compose.prod.yml --env-file .env.prod.local build

# Start the containers
docker-compose -f docker-compose.prod.yml --env-file .env.prod.local up -d

# Check if containers are running
docker ps
```

## Step 5: Initialize the Application

```bash
# Run migrations
docker exec -it price-comparison-backend php artisan migrate --force

# Seed the database (if needed)
docker exec -it price-comparison-backend php artisan db:seed --force

# Generate app key (if not already done)
docker exec -it price-comparison-backend php artisan key:generate

# Create storage link
docker exec -it price-comparison-backend php artisan storage:link

# Index products in Meilisearch
docker exec -it price-comparison-backend php artisan scout:import "App\Models\Product"
```

## Step 6: Verify Deployment

1. Visit https://demo.peshoj.com
2. Check that the frontend loads
3. Test API endpoints: https://demo.peshoj.com/api/statistics
4. Check containers: `docker-compose -f docker-compose.prod.yml ps`
5. Check logs: `docker-compose -f docker-compose.prod.yml logs -f`

## Useful Commands

**Important:** always pass `--env-file .env.prod.local` to every `docker compose` invocation
below. Omitting it silently blanks out `DB_PASSWORD`, `MEILISEARCH_KEY`, and
`SCRAPER_SECRET` for any service that gets (re)created — this has caused real
outages (Meilisearch refusing to start, Laravel losing its DB connection). Also
note the server has Docker Compose v2 only: the command is `docker compose`
(space), not `docker-compose` (hyphen) — the latter doesn't exist here.

```bash
# View logs
docker compose -f docker-compose.prod.yml --env-file .env.prod.local logs -f

# Restart services
docker compose -f docker-compose.prod.yml --env-file .env.prod.local restart

# Stop services
docker compose -f docker-compose.prod.yml --env-file .env.prod.local down

# Update application
git pull origin main
docker compose -f docker-compose.prod.yml --env-file .env.prod.local build
docker compose -f docker-compose.prod.yml --env-file .env.prod.local up -d
docker exec -it price-comparison-backend php artisan migrate --force

# Config must be cleared before it's re-cached, or a stale/broken cached
# config (e.g. from a deploy that ran without --env-file) keeps getting
# re-serialized as-is instead of picking up the corrected environment.
docker exec -it price-comparison-backend php artisan optimize:clear
docker exec -it price-comparison-backend php artisan config:clear
docker exec -it price-comparison-backend php artisan config:cache
docker exec -it price-comparison-backend php artisan route:cache
docker exec -it price-comparison-backend php artisan view:cache

# Octane/FrankenPHP keeps the app booted in memory across requests, so code
# and config changes above aren't visible until workers are reloaded.
docker exec -it price-comparison-backend php artisan octane:reload
```

## CloudPanel Notes

**Finding Your Vhost Config:**

- CloudPanel (Nginx) stores vhost configs in `/etc/nginx/sites-enabled/`
- Use CloudPanel's web interface to edit vhosts safely (it handles placeholders automatically)
- CloudPanel automatically manages SSL certificates via Let's Encrypt
- Direct file path: `/etc/nginx/sites-enabled/demo.peshoj.com.conf`

**If You Need to Edit Vhost Manually:**

```bash
# Find your site's vhost
ls -la /etc/nginx/sites-enabled/
# Look for demo.peshoj.com.conf

# Edit directly
sudo nano /etc/nginx/sites-enabled/demo.peshoj.com.conf

# Test configuration
sudo nginx -t

# Reload Nginx
sudo systemctl reload nginx

# Check CloudPanel's Nginx logs
tail -f /var/log/nginx/error.log
tail -f /home/cloudpanel/htdocs/demo.peshoj.com/logs/error.log
```

## Security Notes

1. Never commit `.env.prod.local` to git
2. Use strong passwords for database and Meilisearch
3. Keep SSL certificates updated
4. Regularly update Docker images
5. Monitor logs for suspicious activity
6. Set up backups for MySQL data volume

## Troubleshooting

**Containers not starting:**

```bash
docker-compose -f docker-compose.prod.yml logs
```

**CloudPanel Nginx can't reach Docker:**

```bash
# Check if containers are listening on correct ports
docker ps
sudo netstat -tlnp | grep -E "8081|3000"

# Test the connections
curl http://localhost:8081/api/statistics
curl http://localhost:3000

# Check Docker logs
docker-compose -f docker-compose.prod.yml logs backend
docker-compose -f docker-compose.prod.yml logs frontend
```

**CloudPanel issues:**

```bash
# Restart CloudPanel services
sudo systemctl restart apache2
# Check CloudPanel logs
sudo journalctl -u cloudpanel -f
```

**SSL issues:**

```bash
sudo certbot renew --dry-run
```

**Database connection issues:**

```bash
docker exec -it price-comparison-mysql mysql -uuser -p
```
