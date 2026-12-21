# Diabetes Health Indicator
Angular (:80) -> PHP API (:8080) -> Flask ML service (internal). Data: `dataset/` (CDC BRFSS 2015, 21 features).

## Run
    cp .env.example .env
    docker compose up -d --build

## Results (Random Forest; SMOTE applied before the split, so likely optimistic)
Accuracy 0.8344, precision 0.8141, recall 0.8669, F1 0.8396, ROC-AUC 0.9139

## Ansible (from Linux/WSL)
    ansible-galaxy collection install community.docker
    ansible-playbook -i ansible/inventory.ini ansible/install_monitoring.yml

## TODO
Research title, baseline citation, novelty, data dictionary, screenshots, AWS EC2 details, paper/ (LaTeX + PDF).
