import time
import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

BASE_URL = "http://127.0.0.1:8000"

# Kredensial PJ & PIC (sesuaikan dengan akun testing di database)
PJ_EMAIL = "pj@polibatam.ac.id"
PJ_PASSWORD = "password123"

PIC_EMAIL = "4342511016"
PIC_PASSWORD = "123321maikel"


@pytest.fixture(scope="function")
def driver():
    driver = webdriver.Chrome()
    driver.maximize_window()
    yield driver
    driver.quit()


def login_user(driver, wait, email, password, role_label):
    """Login menggunakan akun tertentu."""
    driver.get(f"{BASE_URL}/login")

    email_field = wait.until(EC.element_to_be_clickable((By.ID, "login_id")))
    email_field.clear()
    email_field.send_keys(email)

    password_field = wait.until(EC.element_to_be_clickable((By.ID, "password")))
    password_field.clear()
    password_field.send_keys(password)

    login_button = wait.until(
        EC.element_to_be_clickable((By.XPATH, "//button[@type='submit']"))
    )
    login_button.click()

    wait.until(lambda d: "/login" not in d.current_url)
    print(f"Login {role_label} berhasil ({driver.current_url}).")


def klik_menu_sidebar(driver, wait, nama_menu, teks_verifikasi):
    """Klik link menu di sidebar lalu verifikasi teks halaman."""
    menu = wait.until(
        EC.element_to_be_clickable(
            (By.XPATH, f"//a[contains(., '{nama_menu}')]")
        )
    )
    driver.execute_script("arguments[0].click();", menu)

    wait.until(lambda d: "/login" not in d.current_url)
    wait.until(
        EC.presence_of_element_located(
            (By.XPATH, f"//*[contains(., '{teks_verifikasi}')]")
        )
    )
    time.sleep(0.5)
    print(f"Navigasi ke '{nama_menu}' berhasil ({driver.current_url}).")


def test_pj_navigasi_sidebar(driver):
    """Pengujian login dan navigasi sidebar untuk role PJ."""
    wait = WebDriverWait(driver, 15)

    login_user(driver, wait, PJ_EMAIL, PJ_PASSWORD, "PJ")

    klik_menu_sidebar(driver, wait, "Peminjaman Ruangan", "Ruangan")
    klik_menu_sidebar(driver, wait, "Peminjaman Alat", "Alat")
    klik_menu_sidebar(driver, wait, "Persetujuan", "Persetujuan")
    klik_menu_sidebar(driver, wait, "Riwayat", "Riwayat")
    klik_menu_sidebar(driver, wait, "Kelola Ruangan", "Ruangan")
    klik_menu_sidebar(driver, wait, "Kelola Peralatan", "Peralatan")
    klik_menu_sidebar(driver, wait, "Dashboard", "Dashboard")


def test_pic_navigasi_sidebar(driver):
    """Pengujian login dan navigasi sidebar untuk role PIC."""
    wait = WebDriverWait(driver, 15)

    login_user(driver, wait, PIC_EMAIL, PIC_PASSWORD, "PIC")

    klik_menu_sidebar(driver, wait, "Peminjaman Ruangan", "Ruangan")
    klik_menu_sidebar(driver, wait, "Peminjaman Alat", "Alat")
    klik_menu_sidebar(driver, wait, "Persetujuan", "Persetujuan")
    klik_menu_sidebar(driver, wait, "Riwayat", "Riwayat")
    klik_menu_sidebar(driver, wait, "Kelola Ruangan", "Ruangan")
    klik_menu_sidebar(driver, wait, "Kelola Peralatan", "Peralatan")
    klik_menu_sidebar(driver, wait, "Dashboard", "Dashboard")