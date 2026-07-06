import pandas as pd
import joblib

from xgboost import XGBRegressor

from preprocess import load_data

df = load_data("data/river_data.csv")

stations = df["station"].unique()

for station in stations:

    station_df = df[
        df["station"] == station
    ].copy()

    station_df["target"] = (
        station_df["current_level_m"]
        .shift(-4)
    )

    station_df = station_df.dropna()

    features = [

        "current_level_m",
        "previous_level_m",
        "rainfall_mm",

        "water_change",

        "level_lag_1",
        "level_lag_2",
        "level_lag_3",

        "rain_lag_1",
        "rain_lag_2",
        "rain_lag_3"
    ]

    X = station_df[features]
    y = station_df["target"]

    model = XGBRegressor(
        n_estimators=500,
        max_depth=6,
        learning_rate=0.05
    )

    model.fit(X, y)

    filename = (
        f"models/"
        f"{station.lower().replace(' ','_')}"
        f"_model.pkl"
    )

    joblib.dump(model, filename)

    print(
        station,
        "trained"
    )