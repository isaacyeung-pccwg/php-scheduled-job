####### deploy source code ######
echo "Rsync source code from GCP bucket"
sudo -iu root gsutil -m rsync -r -d -e gs://$GCP_PROJECT_BUCKET/$TEAM_FOLDER/html /${ROOT_FOLDER}/$TEAM_FOLDER/html
sudo -iu root gsutil -m rsync -r -d -e gs://$GCP_PROJECT_BUCKET/$TEAM_FOLDER/phpInc /${ROOT_FOLDER}/$TEAM_FOLDER/phpInc
#cp -f secret/$ENV/* /$ROOT_FOLDER/$TEAM_FOLDER/phpInc/