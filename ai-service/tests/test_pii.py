from app.logging_utils import scrub


def test_scrub_masks_email_and_phone():
    out = scrub({
        "guest_email": "jane.doe@example.com",
        "guest_phone": "+1 (415) 555-1212",
        "payment_token": "tok_abcdef1234567890",
        "safe": "hello",
    })
    assert "jane.doe@example.com" not in str(out)
    assert out["safe"] == "hello"
    assert out["guest_email"].endswith("@example.com")
    assert out["guest_phone"].endswith("1212")
    assert out["payment_token"] != "tok_abcdef1234567890"


def test_scrub_inside_string_messages():
    s = scrub("Please email jane@example.com or call +14155551212")
    assert "jane@example.com" not in s
    assert "+14155551212" not in s
