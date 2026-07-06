import pandas as pd


def load_data(path):

    df = pd.read_csv(path)

    df.columns = df.columns.str.strip()

    df["datetime"] = pd.to_datetime(
        df["date"] + " " + df["time"],
        errors="coerce"
    )

    df = df.sort_values(
        ["station", "datetime"]
    )

    df["water_change"] = (
        df["current_level_m"]
        - df["previous_level_m"]
    )

    for lag in [1, 2, 3]:

        df[f"level_lag_{lag}"] = (
            df.groupby("station")
              ["current_level_m"]
              .shift(lag)
        )

        df[f"rain_lag_{lag}"] = (
            df.groupby("station")
              ["rainfall_mm"]
              .shift(lag)
        )

    return df