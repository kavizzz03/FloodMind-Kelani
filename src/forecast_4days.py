import json
import joblib
import os

with open(
    "input/forecast_input.json"
) as f:

    data = json.load(f)

stations = [

    "Norwood",
    "Kithulgala",
    "Deraniyagala",
    "Holombuwa",
    "Glencourse",
    "Hanwella",
    "Nagalagam Street"
]

results = {}

for day in range(1, 5):

    rainfall = (
        data["rainfall_forecast"]
        [f"day{day}"]
    )

    results[f"day{day}"] = {}

    for station in stations:

        model_name = (
            station.lower()
            .replace(" ", "_")
        )

        model = joblib.load(
            f"models/{model_name}_model.pkl"
        )

        level = (
            data["current_levels"]
            [station]
        )

        X = [[

            level,
            level,

            rainfall,

            0,

            level,
            level,
            level,

            rainfall,
            rainfall,
            rainfall
        ]]

        prediction = float(
            model.predict(X)[0]
        )

        results[
            f"day{day}"
        ][station] = round(
            prediction,
            2
        )

        data[
            "current_levels"
        ][station] = prediction

os.makedirs(
    "outputs",
    exist_ok=True
)

with open(
    "outputs/forecast_result.json",
    "w"
) as f:

    json.dump(
        results,
        f,
        indent=4
    )

print(
    json.dumps(
        results,
        indent=4
    )
)