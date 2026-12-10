# Quick deployment script for AwanaPOS to Google Cloud Run (PowerShell)
# Usage: .\deploy.ps1 -ProjectId "YOUR_PROJECT_ID" -ImageTag "latest"

param(
    [Parameter(Mandatory=$true)]
    [string]$ProjectId,
    
    [Parameter(Mandatory=$false)]
    [string]$ImageTag = "latest",
    
    [Parameter(Mandatory=$false)]
    [string]$ServiceName = "awana-pos",
    
    [Parameter(Mandatory=$false)]
    [string]$Region = "us-central1"
)

$ErrorActionPreference = "Stop"

Write-Host "🚀 Deploying AwanaPOS to Google Cloud Run"
Write-Host "   Project: $ProjectId"
Write-Host "   Service: $ServiceName"
Write-Host "   Region: $Region"
Write-Host "   Image Tag: $ImageTag"
Write-Host ""

# Step 1: Configure Docker authentication
Write-Host "📦 Configuring Docker authentication..."
gcloud auth configure-docker gcr.io --quiet

# Step 2: Build Docker image
Write-Host "🔨 Building Docker image..."
docker build -t "gcr.io/$ProjectId/$ServiceName`:$ImageTag" .
if ($LASTEXITCODE -ne 0) { throw "Docker build failed" }

docker tag "gcr.io/$ProjectId/$ServiceName`:$ImageTag" "gcr.io/$ProjectId/$ServiceName`:latest"

# Step 3: Push to Google Container Registry
Write-Host "📤 Pushing image to Google Container Registry..."
docker push "gcr.io/$ProjectId/$ServiceName`:$ImageTag"
if ($LASTEXITCODE -ne 0) { throw "Docker push failed" }

docker push "gcr.io/$ProjectId/$ServiceName`:latest"

# Step 4: Deploy to Cloud Run
Write-Host "⚡ Deploying to Cloud Run..."
gcloud run deploy $ServiceName `
    --image "gcr.io/$ProjectId/$ServiceName`:$ImageTag" `
    --platform managed `
    --region $Region `
    --port 8080 `
    --memory 1Gi `
    --cpu 1 `
    --timeout 3600 `
    --allow-unauthenticated `
    --add-cloudsql-instances "$ProjectId`:$Region`:awana-db" `
    --service-account=default `
    --project $ProjectId

if ($LASTEXITCODE -ne 0) { throw "Cloud Run deployment failed" }

# Step 5: Get the service URL
Write-Host ""
Write-Host "✅ Deployment complete!"
Write-Host ""

$CLOUD_RUN_URL = gcloud run services describe $ServiceName `
    --region $Region `
    --format='value(status.url)' `
    --project $ProjectId

Write-Host "🌐 Service URL: $CLOUD_RUN_URL"
Write-Host ""
Write-Host "📝 Next steps:"
Write-Host "1. Update .env APP_URL to: $CLOUD_RUN_URL"
Write-Host "2. Run migrations: gcloud run jobs execute awana-migrate --region=$Region"
Write-Host "3. Access the app: $CLOUD_RUN_URL"
Write-Host ""
