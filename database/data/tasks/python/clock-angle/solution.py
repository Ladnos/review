def clock_angle(hours: int, minutes: int) -> float:
    if not (0 <= hours < 24 and 0 <= minutes < 60):
        raise ValueError(f"неверное время: {hours}:{minutes}")
    hour_hand = (hours % 12) * 30 + minutes * 0.5
    minute_hand = minutes * 6
    diff = abs(hour_hand - minute_hand)
    return min(diff, 360 - diff)
