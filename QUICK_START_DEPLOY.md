# 🚀 Quick Start: Deploy AwanaPOS to Google Cloud (90-Day Trial)

## Prerequisites

1. **Google Cloud Account** with active 90-day trial ($300 credits)
2. **Google Cloud SDK** installed ([Download](https://cloud.google.com/sdk/docs/install))
3. **Docker Desktop** installed ([Download](https://www.docker.com/products/docker-desktop))
4. **Git** (already in your project)

---

## ⚡ 5-Minute Quick Start

### 1. Initialize Google Cloud Project

```powershell
# Log in to Google Cloud
gcloud auth login

# Set your project (replace with your actual project ID)
$PROJECT_ID = "your-project-123456"
gcloud config set project $PROJECT_ID
gcloud config set compute/region us-central1

# Enable required APIs
gcloud services enable run.googleapis.com sqladmin.googleapis.com
```

### 2. Create Database (Cloud SQL)

```powershell
# Create PostgreSQL instance
gcloud sql instances create awana-db `
    --database-version=POSTGRES_17 `
    --tier=db-f1-micro `
    --region=us-central1

# This may take 2-3 minutes...
# Wait until creation completes

# Create database
gcloud sql databases create laravel --instance=awana-db

# Create database user (replace PASSWORD with something secure)
gcloud sql users create laravel `
    --instance=awana-db `
    --password=YOUR_SECURE_PASSWORD_HERE
```

### 3. Configure Environment

```powershell
# Generate a Laravel app key (do this locally first)
php artisan key:generate

# Copy the key (it will be in .env as APP_KEY=base64:...)
# Update .env.cloud-run with:
#   - APP_URL = your future Cloud Run URL
#   - APP_KEY = the key from above
#   - DB_USERNAME = laravel
#   - DB_PASSWORD = YOUR_SECURE_PASSWORD_HERE
#   - PROJECT_ID in DB_HOST
```

### 4. Build and Deploy

```powershell
# From your project directory
cd C:\Users\ihsanuddin\Documents\GitHub\AwanaPOS

# Run the deployment script
.\deploy.ps1 -ProjectId "your-project-123456" -ImageTag "v1.0"
```

This will:
- ✅ Build the Docker image
- ✅ Push to Google Container Registry
- ✅ Deploy to Cloud Run
- ✅ Output your public URL

### 5. Run Database Migrations

```powershell
# After deployment, run migrations in the cloud
gcloud sql connect awana-db --user=laravel

# In the SQL prompt, run:
# Then exit and run migrations via Cloud Run job

gcloud run jobs create awana-migrate `
    --image="gcr.io/your-project-123456/awana-pos:v1.0" `
    --region=us-central1 `
    --command=php `
    --args="artisan,migrate,--force"

# Execute the job
gcloud run jobs execute awana-migrate --region=us-central1
```

### 6. Access Your App

```powershell
# Get your service URL
gcloud run services describe awana-pos --region us-central1 --format='value(status.url)'

# Open in browser and navigate to "Table QR codes" section
# Generate and print codes for tables 1-20
```

---

## 📊 Cost Breakdown (90-Day Trial: $300 credits)

| Service | Free Tier | Included? |
|---------|-----------|-----------|
| Cloud Run | 2M requests/month | ✅ Yes |
| Cloud SQL (db-f1-micro) | First 30 days | ✅ Partial |
| Networking | First 1 GB/month | ✅ Yes |
| **Total cost during trial** | | **$0** |

---

## 🛠️ Common Tasks

### View Logs
```powershell
gcloud run logs read awana-pos --limit 100
```

### SSH into Database
```powershell
gcloud sql connect awana-db --user=laravel
```

### Update Code and Redeploy
```powershell
# After pushing to git
git add .
git commit -m "Update ordering system"
git push origin main

# Redeploy
.\deploy.ps1 -ProjectId "your-project-123456" -ImageTag "v1.1"
```

### Scale Up (if needed)
```powershell
gcloud run update awana-pos `
    --max-instances 10 `
    --memory 2Gi `
    --region us-central1
```

### View Database Size
```powershell
gcloud sql instances describe awana-db
```

---

## 🔒 Security Checklist

Before going live:

- [ ] Update `APP_KEY` with unique value
- [ ] Set strong `DB_PASSWORD`
- [ ] Enable HTTPS (automatic with Cloud Run ✅)
- [ ] Review `.env` doesn't contain secrets
- [ ] Enable Cloud SQL backup
- [ ] Test table ordering from phone on network
- [ ] Configure firewall rules if needed

---

## ⚠️ Troubleshooting

### "Build failed: Docker command not found"
Install [Docker Desktop](https://www.docker.com/products/docker-desktop)

### "Authentication failed"
Run `gcloud auth login` and choose your account

### "Cloud SQL instance not found"
Verify instance was created: `gcloud sql instances list`

### "Database connection refused"
Check database user and password in `.env.cloud-run`

### "Static assets not loading"
Rebuild and redeploy:
```powershell
npm run build
.\deploy.ps1 -ProjectId "your-project-123456" -ImageTag "v1.1"
```

### "Port 8080 already in use locally"
Cloud Run uses 8080. If testing locally, use: `php artisan serve --port=8001`

---

## 📚 Additional Resources

- **Full deployment guide:** See `DEPLOYMENT_GOOGLE_CLOUD.md`
- **Google Cloud Run docs:** https://cloud.google.com/run/docs
- **Cloud SQL docs:** https://cloud.google.com/sql/docs
- **Laravel deployment:** https://laravel.com/docs/12/deployment

---

## 💡 Tips for Success

1. **Test locally first**
   ```powershell
   composer install
   npm install
   npm run build
   php artisan migrate
   php artisan serve
   ```

2. **Keep backups of your database**
   ```powershell
   gcloud sql backups create --instance=awana-db
   ```

3. **Monitor costs** - Check your trial credits usage in [Google Cloud Console](https://console.cloud.google.com)

4. **Enable debug logs** during first deployment to catch issues
   ```powershell
   gcloud run logs read awana-pos --follow
   ```

---

**Ready to deploy?** Run: `.\deploy.ps1 -ProjectId "YOUR_PROJECT_ID" -ImageTag "v1.0"`

Questions? See `DEPLOYMENT_GOOGLE_CLOUD.md` for detailed instructions.
