# Deploying AwanaPOS to Google Cloud

This guide covers deploying the Laravel ordering system to Google Cloud (90-day trial). Two options are provided:

## Option 1: Google Cloud Run (Recommended - Serverless, $0 for trial credits)

Google Cloud Run is ideal for this application—it's serverless, scales automatically, and fits the free trial budget.

### Prerequisites
- Google Cloud Account with 90-day trial ($300 credits)
- Google Cloud SDK installed (`gcloud` CLI)
- Dockerfile created for the app
- Database persistence solution

### Step 1: Set Up Google Cloud Project

```bash
# Install Google Cloud SDK if not already installed
# From PowerShell: https://cloud.google.com/sdk/docs/install#windows

# Initialize gcloud (choose your project)
gcloud init

# Set your project
gcloud config set project YOUR_PROJECT_ID
gcloud config set compute/region us-central1

# Enable required APIs
gcloud services enable run.googleapis.com sqladmin.googleapis.com storage-api.googleapis.com
```

### Step 2: Create Production Database (Cloud SQL)

For Cloud Run, use **Cloud SQL** (managed PostgreSQL/MySQL) or **Firestore** for data persistence. Cloud SQL is simpler for this app.

```bash
# Create a Cloud SQL instance (PostgreSQL, 1 vCPU, 3.75 GB - free tier eligible)
gcloud sql instances create awana-db \
    --database-version=POSTGRES_17 \
    --tier=db-f1-micro \
    --region=us-central1

# Create a database
gcloud sql databases create laravel --instance=awana-db

# Create a user
gcloud sql users create laravel --instance=awana-db --password=YOUR_SECURE_PASSWORD
```

### Step 3: Create Dockerfile

Create `Dockerfile` in project root:

```dockerfile
FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
    build-base \
    sqlite \
    libpq-dev \
    nodejs \
    npm

RUN docker-php-ext-install pdo pdo_pgsql xml

WORKDIR /app

COPY composer.lock composer.json ./
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/bin --filename=composer && \
    composer install --no-dev --no-scripts

COPY . .

RUN composer run-script post-autoload-dump && \
    npm install && \
    npm run build

RUN chown -R www-data:www-data /app

# Set up for Cloud Run
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

RUN mkdir -p storage/logs && chown -R www-data:www-data storage

EXPOSE 8080

# Health check for Cloud Run
HEALTHCHECK --interval=30s --timeout=10s --start-period=5s --retries=3 \
    CMD php -r "file_get_contents('http://localhost:8080/');" || exit 1

CMD ["php", "-S", "0.0.0.0:8080", "-t", "public"]
```

### Step 4: Create .env.production

Create `config/cloud-run.env` with production values:

```env
APP_NAME=AwanaPOS
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR_CLOUD_RUN_URL  # You'll get this after deployment

# Database - Cloud SQL connection
DB_CONNECTION=pgsql
DB_HOST=/cloudsql/PROJECT_ID:us-central1:awana-db
DB_PORT=5432
DB_DATABASE=laravel
DB_USERNAME=laravel
DB_PASSWORD=YOUR_SECURE_PASSWORD

LOG_CHANNEL=stderr
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync

# Security
SESSION_SECURE_COOKIES=true
SESSION_SAME_SITE=lax

# Disable debug bar in production
DEBUGBAR_ENABLED=false
```

### Step 5: Build and Push Docker Image

```bash
# Configure Docker for Google Cloud
gcloud auth configure-docker gcr.io

# Build the Docker image
docker build -t gcr.io/YOUR_PROJECT_ID/awana-pos:latest .

# Push to Google Container Registry
docker push gcr.io/YOUR_PROJECT_ID/awana-pos:latest
```

### Step 6: Deploy to Cloud Run

```bash
gcloud run deploy awana-pos \
    --image gcr.io/YOUR_PROJECT_ID/awana-pos:latest \
    --platform managed \
    --region us-central1 \
    --port 8080 \
    --memory 1Gi \
    --cpu 1 \
    --allow-unauthenticated \
    --set-env-vars "APP_KEY=YOUR_LARAVEL_KEY" \
    --add-cloudsql-instances PROJECT_ID:us-central1:awana-db \
    --service-account=default
```

### Step 7: Run Migrations

```bash
# Get the Cloud Run service URL
gcloud run services describe awana-pos --region us-central1

# Run migrations via Cloud Run job or SSH into instance
gcloud run jobs create awana-migrate \
    --image=gcr.io/YOUR_PROJECT_ID/awana-pos:latest \
    --region=us-central1 \
    --command="php" \
    --args="artisan,migrate,--force"

gcloud run jobs execute awana-migrate --region=us-central1
```

### Step 8: Set App URL and Generate QR Codes

After deployment, update `.env` with your Cloud Run URL:

```bash
# Get your Cloud Run URL
CLOUD_RUN_URL=$(gcloud run services describe awana-pos --region us-central1 --format='value(status.url)')

# Access your app at $CLOUD_RUN_URL and go to "Table QR codes" to generate and print codes
```

---

## Option 2: Google Cloud Compute Engine (Traditional VM)

If you prefer a standard server approach:

### Step 1: Create VM Instance

```bash
gcloud compute instances create awana-server \
    --image-family=debian-12 \
    --image-project=debian-cloud \
    --machine-type=e2-micro \
    --zone=us-central1-a \
    --scopes=cloud-platform \
    --metadata-from-file startup-script=startup.sh
```

### Step 2: Create startup.sh

```bash
#!/bin/bash
set -e

# Update system
apt-get update
apt-get install -y php8.4-fpm php8.4-pdo php8.4-pgsql php8.4-xml php8.4-curl \
    nginx composer git nodejs npm sqlite3

# Clone or deploy repository
cd /var/www
git clone YOUR_REPO_URL awana-pos
cd awana-pos

# Install dependencies
composer install
npm install
npm run build

# Configure environment
cp .env.example .env
php artisan key:generate
php artisan migrate

# Set up Nginx
# ... (configure virtual host)

# Start services
systemctl restart php8.4-fpm nginx
systemctl enable php8.4-fpm nginx
```

### Step 3: Configure Firewall

```bash
gcloud compute firewall-rules create allow-http \
    --allow=tcp:80,tcp:443
```

### Step 4: Access VM

```bash
gcloud compute ssh awana-server --zone=us-central1-a
```

---

## Troubleshooting

### Cloud Run Issues

**Problem**: "Service requires at least 1 replica" error
```bash
# Ensure your service has CPU always allocated
gcloud run update awana-pos --cpu-throttling
```

**Problem**: Database connection timeout
```bash
# Verify Cloud SQL connection string in .env
# Format: /cloudsql/PROJECT_ID:REGION:INSTANCE_NAME
```

**Problem**: Static assets not loading
```bash
# Rebuild with proper public directory
npm run build
docker build --no-cache -t gcr.io/YOUR_PROJECT_ID/awana-pos:latest .
docker push gcr.io/YOUR_PROJECT_ID/awana-pos:latest
gcloud run deploy awana-pos --image gcr.io/YOUR_PROJECT_ID/awana-pos:latest
```

### Database Issues

```bash
# Connect to Cloud SQL for debugging
gcloud sql connect awana-db --user=laravel

# View logs
gcloud run logs read awana-pos --limit 50

# Check migrations
gcloud sql operations list --instance=awana-db
```

---

## Cost Estimation (90-Day Trial: $300 credits)

| Service | Free Tier | Estimated Cost |
|---------|-----------|----------------|
| Cloud Run | 2M requests/month | $0 (included) |
| Cloud SQL (db-f1-micro) | First 30 days free | ~$10/month after |
| Container Registry | 500MB storage free | ~$0.10/GB after |
| **Total** | | **$0 during trial** |

---

## Monitoring & Maintenance

### View Logs
```bash
gcloud run logs read awana-pos --limit 100 --follow
```

### Scale Resources
```bash
gcloud run update awana-pos \
    --max-instances 10 \
    --memory 2Gi
```

### Database Backups
```bash
gcloud sql backups create --instance=awana-db
```

### Update Code
```bash
git push origin main
docker build -t gcr.io/YOUR_PROJECT_ID/awana-pos:v2 .
docker push gcr.io/YOUR_PROJECT_ID/awana-pos:v2
gcloud run deploy awana-pos --image gcr.io/YOUR_PROJECT_ID/awana-pos:v2
```

---

## Security Checklist

- [ ] Change all default passwords
- [ ] Update `APP_KEY` with a unique value
- [ ] Enable HTTPS (automatic with Cloud Run)
- [ ] Restrict database access to Cloud Run service account
- [ ] Enable Cloud Armor for DDoS protection
- [ ] Regular database backups enabled
- [ ] No sensitive data in Git repository
- [ ] Use `.env` only locally; store secrets in Cloud Secret Manager

---

## Next Steps

1. **Choose Option 1 (Cloud Run)** for easiest deployment
2. **Replace placeholders** (PROJECT_ID, passwords, URLs)
3. **Follow Step 1 through Step 8**
4. **Test table ordering** at the Cloud Run URL
5. **Print QR codes** for tables 1-20

For questions: See [Google Cloud Documentation](https://cloud.google.com/run/docs)
