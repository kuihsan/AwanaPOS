#!/bin/bash
# Quick deployment script for AwanaPOS to Google Cloud Run
# Usage: ./deploy.sh YOUR_PROJECT_ID YOUR_IMAGE_TAG

set -e

PROJECT_ID=${1:-}
IMAGE_TAG=${2:-latest}
SERVICE_NAME="awana-pos"
REGION="us-central1"

if [ -z "$PROJECT_ID" ]; then
    echo "Usage: ./deploy.sh PROJECT_ID [IMAGE_TAG]"
    echo "Example: ./deploy.sh my-project-123 v1.0"
    exit 1
fi

echo "🚀 Deploying AwanaPOS to Google Cloud Run"
echo "   Project: $PROJECT_ID"
echo "   Service: $SERVICE_NAME"
echo "   Region: $REGION"
echo "   Image Tag: $IMAGE_TAG"
echo ""

# Step 1: Configure Docker authentication
echo "📦 Configuring Docker authentication..."
gcloud auth configure-docker gcr.io --quiet

# Step 2: Build Docker image
echo "🔨 Building Docker image..."
docker build -t gcr.io/$PROJECT_ID/$SERVICE_NAME:$IMAGE_TAG .
docker tag gcr.io/$PROJECT_ID/$SERVICE_NAME:$IMAGE_TAG gcr.io/$PROJECT_ID/$SERVICE_NAME:latest

# Step 3: Push to Google Container Registry
echo "📤 Pushing image to Google Container Registry..."
docker push gcr.io/$PROJECT_ID/$SERVICE_NAME:$IMAGE_TAG
docker push gcr.io/$PROJECT_ID/$SERVICE_NAME:latest

# Step 4: Deploy to Cloud Run
echo "⚡ Deploying to Cloud Run..."
gcloud run deploy $SERVICE_NAME \
    --image gcr.io/$PROJECT_ID/$SERVICE_NAME:$IMAGE_TAG \
    --platform managed \
    --region $REGION \
    --port 8080 \
    --memory 1Gi \
    --cpu 1 \
    --timeout 3600 \
    --allow-unauthenticated \
    --add-cloudsql-instances $PROJECT_ID:$REGION:awana-db \
    --service-account=default \
    --project $PROJECT_ID

# Step 5: Get the service URL
echo ""
echo "✅ Deployment complete!"
echo ""
CLOUD_RUN_URL=$(gcloud run services describe $SERVICE_NAME \
    --region $REGION \
    --format='value(status.url)' \
    --project $PROJECT_ID)

echo "🌐 Service URL: $CLOUD_RUN_URL"
echo ""
echo "📝 Next steps:"
echo "1. Update .env APP_URL to: $CLOUD_RUN_URL"
echo "2. Run migrations: gcloud run jobs execute awana-migrate --region=$REGION"
echo "3. Access the app: $CLOUD_RUN_URL"
echo ""
