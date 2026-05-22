from app.logging_utils import scrub, mask_generic


def test_scrub_masks_email_and_phone_in_strings():
    out = scrub("Contact: foo.bar@example.com or +1 555 555 1234")
    assert "foo.bar@example.com" not in out
    assert "555 555 1234" not in out


def test_scrub_dict_keys():
    out = scrub({
        "guest_email": "ada@example.com",
        "guest_phone": "+15551234567",
        "payment_token": "tok_secret_VALUE_1234567890",
        "password": "hunter2",
    })
    assert out["guest_email"].endswith("@example.com")
    assert "ada" not in out["guest_email"]
    assert out["guest_phone"].endswith("4567")
    assert out["password"] == "[REDACTED]"
    assert out["payment_token"] != "tok_secret_VALUE_1234567890"


def test_mask_generic():
    assert mask_generic("abcdefgh", keep=2) == "ab****gh"
    assert mask_generic("ab") == "**"
