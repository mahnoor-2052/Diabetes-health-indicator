import joblib
import pandas as pd
from flask import Flask, jsonify, request
from flask_cors import CORS

app = Flask(__name__)
CORS(app, origins=["http://localhost:4200", "http://127.0.0.1:4200"])

bundle = joblib.load("model.joblib")
imputer = bundle["imputer"]
scaler = bundle["scaler"]
model = bundle["model"]
FEATURES = bundle["features"]


@app.route("/")
def home():
    return jsonify({"message": "Welcome to the Diabetes Health Indicator API!"})


@app.route("/api/hello")
def hello():
    return jsonify({"message": "Hello from Flask Backend!", "status": "success"})


@app.route("/api/predict", methods=["POST"])
def predict():
    data = request.get_json(silent=True) or {}
    missing = [f for f in FEATURES if f not in data]
    if missing:
        return jsonify({"status": "error", "missing": missing}), 400
    try:
        row = pd.DataFrame([[float(data[f]) for f in FEATURES]], columns=FEATURES)
    except (TypeError, ValueError):
        return jsonify({"status": "error", "message": "All values must be numbers"}), 400

    X = scaler.transform(imputer.transform(row))
    prob = float(model.predict_proba(X)[0][1])
    return jsonify({
        "status": "success",
        "prediction": int(prob >= 0.5),
        "probability": round(prob, 4),
        "label": "Higher diabetes risk" if prob >= 0.5 else "Lower diabetes risk",
    })


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000, debug=False)