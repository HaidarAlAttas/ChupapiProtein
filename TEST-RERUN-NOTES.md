# ChupapiProtein – PHPUnit follow-up

## Actual first run (provided by the team)

Command: `php artisan test`

- Tests: 44
- Passed: 39
- Failed: 4
- Errors: 1
- Assertions: 199
- Duration: 322 ms

### Failures

1. `Tests\\Feature\\AuthApiTest::test_logout_revokes_the_current_token` – expected 401 after logout, received 200.
2. `Tests\\Feature\\CustomerApiTest::test_deleting_customer_revokes_existing_personal_access_tokens` – expected 401 after account deletion, received 200.
3. `Tests\\Feature\\StorefrontSystemTest::test_system_scenario_3_admin_creates_deletes_customer_and_deleted_account_cannot_login` – expected 401 after deletion, received 200.
4. `Tests\\Feature\\StorefrontSystemTest::test_customers_cannot_view_or_modify_another_customers_cart_lines` – expected `data.item_count` 0 for the second customer, received 1.

### Error

`Tests\\Feature\\ExampleTest::test_the_application_returns_a_successful_response` – Laravel reported: `No application encryption key has been specified.`

## Test corrections prepared in this package

- Clear cached Laravel authentication guards between test requests when changing bearer-token identities. This addresses a possible test-application guard cache issue; a rerun is needed to confirm.
- In the customer deletion revocation test, explicitly switch away from the `actingAs(admin)` test user and use a real admin bearer token for deletion.
- Add a dedicated test-only `APP_KEY` in `backend/phpunit.xml`. This does not change the private `APP_KEY` in a developer's `.env` file.

## Rerun commands

From `backend/`:

```bash
php artisan test
php artisan test --filter=AuthApiTest
php artisan test --filter=CustomerApiTest
php artisan test --filter=StorefrontSystemTest
```

The changes in this package are not yet verified by a second PHPUnit run. Do not mark them as passing until the rerun confirms it.
