#!/usr/bin/env python3

import RPi.GPIO as GPIO
import os
import time
import logging
from pathlib import Path

# === CONFIG ===
BUTTON_GPIO = 3             # GPIO pin 3 (Physical pin 5) LHS 3rd pin down from the top
# GPIO GND is physical pin 6, to the right of phy pin 5

# LED_GPIO = 13             # (Future use) GPIO pin 13 (Physical pin 33) = LED anode, LHS 4th pin from the bottom
# GND for LED is  phy pin 34, RHS, 4 pins from bottom, next to LED phy pin 33
HOLD_TIME_THRESHOLD = 2.0   # seconds
DEBOUNCE_TIME = 50          # milliseconds

# Setup logging
SCRIPT_DIR = Path(__file__).resolve().parent
LOG_FILE = SCRIPT_DIR / "shutdownBtn.log"

logging.basicConfig(
    filename=LOG_FILE,
    level=logging.INFO,
    format="%(asctime)s - %(levelname)s - %(message)s"
)

# Setup GPIO
GPIO.setmode(GPIO.BCM)
GPIO.setup(BUTTON_GPIO, GPIO.IN, pull_up_down=GPIO.PUD_UP)

# (Commented for future LED use)
# GPIO.setup(LED_GPIO, GPIO.OUT)
# GPIO.output(LED_GPIO, GPIO.LOW)

def log_and_print(message):
    print(message)
    logging.info(message)

# (Commented for future LED use)
# def blink_led(times=3, interval=0.2):
#     for _ in range(times):
#         GPIO.output(LED_GPIO, GPIO.HIGH)
#         time.sleep(interval)
#         GPIO.output(LED_GPIO, GPIO.LOW)
#         time.sleep(interval)

def handle_button_press():
    press_time = time.time()
    log_and_print("Button pressed. Measuring hold time...")

    # (LED ON while holding - future)
    # GPIO.output(LED_GPIO, GPIO.HIGH)

    while GPIO.input(BUTTON_GPIO) == GPIO.LOW:
        time.sleep(0.1)

    hold_duration = time.time() - press_time
    log_and_print(f"Button held for {hold_duration:.2f} seconds.")

    # (LED OFF after release - future)
    # GPIO.output(LED_GPIO, GPIO.LOW)

    if hold_duration >= HOLD_TIME_THRESHOLD:
        log_and_print("TEST = Hold time exceeded threshold. Shutting down.")
        # blink_led(5, 0.1)
        os.system("/sbin/shutdown -h now")
    else:
        log_and_print("TEST = Short press detected. Rebooting.")
        # blink_led(2, 0.2)
        os.system("/sbin/reboot")

try:
    log_and_print("Shutdown Button Service Started.")
    while True:
        GPIO.wait_for_edge(BUTTON_GPIO, GPIO.FALLING, bouncetime=DEBOUNCE_TIME)

        # Manual debounce
        time.sleep(0.05)
        if GPIO.input(BUTTON_GPIO) == GPIO.LOW:
            handle_button_press()

#except KeyboardInterrupt:
#    log_and_print("Shutdown Button Service Interrupted by Keyboard.")
except Exception as e:
    logging.error(f"Unexpected error: {e}")
finally:
    GPIO.cleanup()
    log_and_print("GPIO Cleaned up. Exiting.")
