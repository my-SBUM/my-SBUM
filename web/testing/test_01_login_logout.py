import time
import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

# Sesuaikan URL dasar Laravel kamu (misal php artisan serve di port 8000)
BASE_URL = "http://127.0.0.1:8000"

# Sesuaikan email/username & password akun dummy yang ada di database `sbum`
ACCOUNTS = [
    ("admin", "admin@polibatam.ac.id", "password123", "/admin/dashboard"),
    ("kepala", "kepala@polibatam.ac.id", "password123", "/kepala/dashboard"),
    ("pic", "pj@polibatam.ac.id", "password123", "/pic/dashboard"),
]


@pytest.fixture(scope="function")
def driver():
    driver = webdriver.Chrome()
    driver.maximize_window()
    yield driver
    driver.quit()


def lakukan_logout(driver, wait):
    """Submit form logout langsung via JavaScript."""
    logout_form = wait.until(
        EC.presence_of_element_located(
            (By.XPATH, "//form[contains(@action, '/logout')]")
        )
    )
    driver.execute_script("arguments[0].submit();", logout_form)


@pytest.mark.parametrize("role,email,password,expected_path", ACCOUNTS)
def test_login_and_logout(driver, role, email, password, expected_path):
    wait = WebDriverWait(driver, 15)

    # 1. Buka halaman login
    driver.get(f"{BASE_URL}/login")

    # 2. Isi email/username & password sesuai atribut di login.blade.php
    email_field = wait.until(
        EC.element_to_be_clickable((By.ID, "login_id"))
    )
    email_field.clear()
    email_field.send_keys(email)
    time.sleep(0.5)

    password_field = wait.until(
        EC.element_to_be_clickable((By.ID, "password"))
    )
    password_field.clear()
    password_field.send_keys(password)
    time.sleep(0.5)

    # 3. Klik tombol Login / Submit
    login_button = wait.until(
        EC.element_to_be_clickable((By.XPATH, "//button[@type='submit']"))
    )
    login_button.click()

    # 4. Pastikan redirect ke dashboard sesuai role
    wait.until(lambda d: expected_path in d.current_url)
    assert expected_path in driver.current_url, (
        f"Login role {role} gagal. URL saat ini: {driver.current_url}"
    )
    print(f"Login role '{role}' berhasil ke {driver.current_url}")
    time.sleep(1.5)

    # 5. Lakukan Logout dan pastikan kembali ke halaman login
    lakukan_logout(driver, wait)
    wait.until(lambda d: "/login" in d.current_url)
    assert "/login" in driver.current_url, (
        f"Logout role {role} gagal. URL saat ini: {driver.current_url}"
    )
    print(f"Logout role '{role}' berhasil.")