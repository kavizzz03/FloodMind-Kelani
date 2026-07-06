from database import get_connection

def save_prediction(
        station_id,
        prediction_date,
        prediction_day,
        water_level,
        rainfall,
        flood_status):

    conn = get_connection()

    cursor = conn.cursor()

    sql = """
    INSERT INTO future_predictions
    (
        station_id,
        prediction_date,
        prediction_day,
        predicted_water_level,
        predicted_rainfall,
        flood_status
    )
    VALUES
    (
        %s,%s,%s,%s,%s,%s
    )
    """

    cursor.execute(
        sql,
        (
            station_id,
            prediction_date,
            prediction_day,
            water_level,
            rainfall,
            flood_status
        )
    )

    conn.commit()

    cursor.close()
    conn.close()