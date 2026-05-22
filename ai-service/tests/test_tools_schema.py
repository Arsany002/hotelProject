from app.tools_schema import tool_declarations


def test_schema_has_required_tools():
    names = {t["name"] for t in tool_declarations()}
    for required in ("search_rooms", "check_availability", "get_price", "create_booking", "lookup_booking", "search_knowledge_base"):
        assert required in names


def test_create_booking_requires_core_fields():
    spec = next(t for t in tool_declarations() if t["name"] == "create_booking")
    required = set(spec["parameters"]["required"])
    assert {"room_id", "guest_name", "guest_email", "check_in", "check_out"}.issubset(required)
