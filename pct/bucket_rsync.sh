####### rsync configure to gcp bucket ######
echo "Rsync source code to GCP bucket"
gsutil -m rsync -r -d -e html gs://$GCP_PROJECT_BUCKET/$TEAM_FOLDER/html
gsutil -m rsync -r -d -e phpInc gs://$GCP_PROJECT_BUCKET/$TEAM_FOLDER/phpInc