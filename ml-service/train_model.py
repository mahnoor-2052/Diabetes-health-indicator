import json
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from imblearn.over_sampling import SMOTE
from sklearn.ensemble import RandomForestClassifier
from sklearn.impute import SimpleImputer
from sklearn.metrics import (accuracy_score, f1_score, hamming_loss,
                             precision_score, recall_score, roc_auc_score)
from sklearn.model_selection import train_test_split
from sklearn.preprocessing import MinMaxScaler
from sklearn.tree import DecisionTreeClassifier

DATA = (Path(__file__).resolve().parent.parent / "dataset"
        / "diabetes_binary_health_indicators_BRFSS2015.csv")

df = pd.read_csv(DATA)
print("Dataset shape:", df.shape)

X = df.drop("Diabetes_binary", axis=1)
y = df["Diabetes_binary"]
features = list(X.columns)

imputer = SimpleImputer(strategy="median")
X_imputed = imputer.fit_transform(X)

scaler = MinMaxScaler()
X_scaled = scaler.fit_transform(X_imputed)

X_smote, y_smote = SMOTE(random_state=42).fit_resample(X_scaled, y)
print("After SMOTE:", X_smote.shape)

X_train, X_test, y_train, y_test = train_test_split(
    X_smote, y_smote, test_size=0.30, random_state=42, stratify=y_smote
)


def evaluate(model):
    pred = model.predict(X_test)
    prob = model.predict_proba(X_test)[:, 1]
    return {
        "precision": round(precision_score(y_test, pred), 4),
        "recall": round(recall_score(y_test, pred), 4),
        "f1": round(f1_score(y_test, pred), 4),
        "accuracy": round(accuracy_score(y_test, pred), 4),
        "roc_auc": round(roc_auc_score(y_test, prob), 4),
        "hamming_loss": round(hamming_loss(y_test, pred), 4),
    }


dt = DecisionTreeClassifier(max_depth=5, random_state=42).fit(X_train, y_train)
rf = RandomForestClassifier(
    n_estimators=100, max_depth=10, random_state=42, n_jobs=-1
).fit(X_train, y_train)

metrics = {"decision_tree": evaluate(dt), "random_forest": evaluate(rf)}
print(json.dumps(metrics, indent=2))

joblib.dump(
    {"imputer": imputer, "scaler": scaler, "model": rf, "features": features},
    "model.joblib", compress=3,
)
with open("metrics.json", "w") as f:
    json.dump(metrics, f, indent=2)
print("Saved model.joblib and metrics.json")