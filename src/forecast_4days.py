import json
import joblib
import os

from datetime import date, timedelta

from database import get_connection
from weather_api import get_rainfall_forecast
from save_predictions import save_prediction


def get_flood_status(
        level,
        minor,
        major,
        critical):

    if level >= critical:
        return "Critical Flood"

    elif level >= major:
        return "Major Flood"

    elif level >= minor:
        return "Minor Flood"

    return "Normal"


conn = get_connection()

cursor = conn.cursor(dictionary=True)

cursor.execute("""

SELECT
    id,
    name,
    latitude,
    longitude,
    minor_flood_m,
    major_flood_m,
    critical_flood_m
FROM stations

""")

stations = cursor.fetchall()

results = {}

for day in range(1, 5):

    results[f"day{day}"] = {}

for station in stations:

    station_id = station["id"]

    station_name = (
        station["name"]
        .replace("Station 1 - ", "")
        .replace("Station 2 - ", "")
        .replace("Station 3 - ", "")
        .replace("Station 4 - ", "")
        .replace("Station 5 - ", "")
        .replace("Station 6 - ", "")
        .replace("Station 7 - ", "")
    )

    cursor.execute("""

    SELECT
        scaled_depth_meters,
        rainfall
    FROM water_level_logs
    WHERE station_id=%s
    ORDER BY recorded_at DESC
    LIMIT 1

    """, (station_id,))

    latest = cursor.fetchone()

    if not latest:
        continue

    current_level = float(
        latest["scaled_depth_meters"]
    )

    rainfall_forecast = get_rainfall_forecast(
        station["latitude"],
        station["longitude"]
    )

    model_name = (
        station_name.lower()
        .replace(" ", "_")
    )

    model = joblib.load(
        f"models/{model_name}_model.pkl"
    )

    working_level = current_level

    for day in range(1, 5):

        rainfall = float(
            rainfall_forecast[day - 1]
        )

        X = [[

            working_level,
            working_level,

            rainfall,

            0,

            working_level,
            working_level,
            working_level,

            rainfall,
            rainfall,
            rainfall
        ]]

        prediction = float(
            model.predict(X)[0]
        )

        status = get_flood_status(
            prediction,
            float(station["minor_flood_m"]),
            float(station["major_flood_m"]),
            float(station["critical_flood_m"])
        )

        future_date = (
            date.today()
            + timedelta(days=day)
        )

        save_prediction(
            station_id,
            future_date,
            day,
            prediction,
            rainfall,
            status
        )

        results[
            f"day{day}"
        ][station_name] = {

            "water_level": round(
                prediction,
                2
            ),

            "rainfall": rainfall,

            "status": status
        }

        working_level = prediction

cursor.close()
conn.close()

os.makedirs(
    "outputs",
    exist_ok=True
)

with open(
        "outputs/forecast_result.json",
        "w") as f:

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