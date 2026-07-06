import requests

def get_rainfall_forecast(
        latitude,
        longitude):

    url = (
        f"https://api.open-meteo.com/v1/forecast"
        f"?latitude={latitude}"
        f"&longitude={longitude}"
        f"&daily=precipitation_sum"
        f"&forecast_days=4"
        f"&timezone=Asia/Colombo"
    )

    response = requests.get(url)

    data = response.json()

    return data["daily"]["precipitation_sum"]