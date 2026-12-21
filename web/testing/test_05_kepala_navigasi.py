import time
import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

BASE_URL = "http://127.0.0.1:8000"

# Kredensial Kepala SBUM (sesuaikan dengan akun testing di database)
KEPALA_EMAIL = "kepala@polibatam.ac.id"
KEPALA_PASSWORD = "password123"


@pytest.fixture(scope="function")
def driver():
    driver = webdriver.Chrome()
    driver.maximize_window()
    yield driver
    driver.quit()


def login_kepala(driver, wait):
    """Login sebagai Kepala SBUM."""
    driver.get(f"{BASE_URL}/login")

    email_field = wait.until(EC.element_to_be_clickable((By.ID, "login_id")))
    email_field.clear()
    email_field.send_keys(KEPALA_EMAIL)

    password_field = wait.until(EC.element_to_be_clickable((By.ID, "password")))
    password_field.clear()
    password_field.send_keys(KEPALA_PASSWORD)

    login_button = wait.until(
        EC.element_to_be_clickable((By.XPATH, "//button[@type='submit']"))
    )
    login_button.click()

    wait.until(lambda d: "/login" not in d.current_url)
    print(f"Login Kepala SBUM berhasil ({driver.current_url}).")


def klik_menu_sidebar(driver, wait, nama_menu, url_mengandung, teks_verifikasi):
    """Klik link menu di sidebar lalu verifikasi URL dan teks halaman."""
    menu = wait.until(
        EC.element_to_be_clickable(
            (By.XPATH, f"//a[contains(., '{nama_menu}')]")
        )
    )
    driver.execute_script("arguments[0].click();", menu)

    wait.until(lambda d: url_mengandung in d.current_url)
    wait.until(
        EC.presence_of_element_located(
            (By.XPATH, f"//*[contains(., '{teks_verifikasi}')]")
        )
    )
    time.sleep(0.5)
    print(f"Navigasi ke '{nama_menu}' berhasil ({driver.current_url}).")


def test_kepala_navigasi_sidebar(driver):
    wait = WebDriverWait(driver, 15)

    # 1. Login sebagai Kepala SBUM
    login_kepala(driver, wait)

    # 2. Navigasi ke menu Persetujuan
    klik_menu_sidebar(
        driver,
        wait,
        nama_menu="Persetujuan",
        url_mengandung="/kepala",
        teks_verifikasi="Persetujuan",
    )

    # 3. Navigasi ke menu Kalender Peminjaman
    klik_menu_sidebar(
        driver,
        wait,
        nama_menu="Kalender Peminjaman",
        url_mengandung="/kepala",
        teks_verifikasi="Kalender",
    )

    # 4. Navigasi ke menu Kelola Admin
    klik_menu_sidebar(
        driver,
        wait,
        nama_menu="Kelola Admin",
        url_mengandung="/kepala",
        teks_verifikasi="Admin",
    )

    # 5. Kembali ke Dashboard
    klik_menu_sidebar(
        driver,
        wait,
        nama_menu="Dashboard",
        url_mengandung="/kepala",
        teks_verifikasi="Dashboard",
    )