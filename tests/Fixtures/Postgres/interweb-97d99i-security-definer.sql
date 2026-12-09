-- Stand-in for the server-side change that is still pending: the item-tracking triggers and the serial
-- function must run with their owner's rights, because the restricted website role has no access to the
-- mu_runtime schema (and must not get it). Delete this file, and its mount in
-- docker/docker-compose.integration-test-interweb.yaml, once the server's own migrations ship SECURITY DEFINER
-- and interweb-97d99i-schema.sql has been re-dumped.
ALTER FUNCTION mu_runtime.track_character_items() SECURITY DEFINER;
ALTER FUNCTION mu_runtime.track_warehouse_items() SECURITY DEFINER;
ALTER FUNCTION mu_runtime.track_warehouse_bank_epoch() SECURITY DEFINER;
ALTER FUNCTION mu_runtime.track_ground_item() SECURITY DEFINER;
ALTER FUNCTION public."WZ_GetItemSerial"() SECURITY DEFINER;
