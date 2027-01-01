-- The website's two database roles. Run as the database owner in the game database; safe to run again.
-- The passwords come from the session settings web.app_password and web.game_password (set by init-database.sh).
-- mu_web_app owns only its own database (MuOnline_Web); mu_web_game is the website's access to the game tables.
DO $$
DECLARE
  app_password text := current_setting('web.app_password');
  game_password text := current_setting('web.game_password');
BEGIN
  IF length(app_password) < 16 OR length(game_password) < 16 THEN
    RAISE EXCEPTION 'The web database passwords need at least 16 characters';
  END IF;
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'mu_web_app') THEN
    CREATE ROLE mu_web_app LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS;
  END IF;
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'mu_web_game') THEN
    CREATE ROLE mu_web_game LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS;
  END IF;
  EXECUTE format('ALTER ROLE mu_web_app PASSWORD %L', app_password);
  EXECUTE format('ALTER ROLE mu_web_game PASSWORD %L', game_password);
  EXECUTE format('REVOKE CONNECT ON DATABASE %I FROM PUBLIC', current_database());
  EXECUTE format('GRANT CONNECT ON DATABASE %I TO mu_web_game', current_database());
  EXECUTE format('REVOKE CONNECT ON DATABASE %I FROM mu_web_app', current_database());
END $$;

GRANT USAGE ON SCHEMA public TO mu_web_game;
-- What the site's Season 6 profile reads. Letters, chat and our own schemas are not among it.
GRANT SELECT ON "MEMB_INFO", "MEMB_STAT", "AccountCharacter", "Character", "Warehouse", "ExtWarehouse", "Guild",
  "GuildMember", "GameServerInfo", "MuCastle_DATA", "MasterSkillTree", "Gens_Rank", "LuckyCoin", "CashShopData",
  "MEMB_CREDITS", "EventRanking", "ServerFirst", "WeeklyContest",
  "EventRankingWeek", "WeeklyContestWinner", "EventRankingHistory"
  TO mu_web_game;
-- What it writes, column by column: registration, activation, password, reset, grand reset, stats, zen, move, PK clear,
-- moderation, items. Nothing is deleted. A new name or class is not in it (docs/WEB.md).
GRANT INSERT ("memb___id", "memb__pwd", "memb_name", "sno__numb", "mail_addr", "bloc_code", "ctl1_code"),
  UPDATE ("memb__pwd", "mail_addr", "bloc_code") ON "MEMB_INFO" TO mu_web_game;
GRANT UPDATE ("cLevel", "Experience", "LevelUpPoint", "Strength", "Dexterity", "Vitality", "Energy", "Leadership",
  "ResetCount", "MasterResetCount", "Money", "MapNumber", "MapPosX", "MapPosY", "PkLevel", "PkCount", "PkTime",
  "CtlCode", "Inventory") ON "Character" TO mu_web_game;
-- Credits are one balance for the site and the game.
GRANT INSERT, UPDATE ON "MEMB_CREDITS" TO mu_web_game;
GRANT UPDATE ("Items", "Money") ON "Warehouse", "ExtWarehouse" TO mu_web_game;
-- SELECT ... FOR UPDATE needs UPDATE on one column: the site holds these rows while it writes for an offline player, so
-- nobody enters the game meanwhile. It writes neither column.
GRANT UPDATE ("ServerName") ON "MEMB_STAT" TO mu_web_game;
GRANT UPDATE ("ExtClass") ON "AccountCharacter" TO mu_web_game;
GRANT EXECUTE ON FUNCTION "WZ_GetItemSerial"() TO mu_web_game;
-- Coins are only given, through this function; "CashShopData" itself stays read-only.
REVOKE ALL ON FUNCTION "WZ_WebAddCoins"(text, text, bigint, text) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION "WZ_WebAddCoins"(text, text, bigint, text) TO mu_web_game;
