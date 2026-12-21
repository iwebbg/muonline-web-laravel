--
-- PostgreSQL database dump
--

\restrict NpfVJIGj5GqRqhGqi8lWqw1assDb2VVgbHoMxQCVw88g86q7sc3OA5Yr6SNqjp2

-- Dumped from database version 18.7 (Debian 18.7-1.pgdg13+5)
-- Dumped by pg_dump version 18.7 (Debian 18.7-1.pgdg13+5)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: mu_admin; Type: SCHEMA; Schema: -; Owner: -
--

CREATE SCHEMA mu_admin;


--
-- Name: mu_runtime; Type: SCHEMA; Schema: -; Owner: -
--

CREATE SCHEMA mu_runtime;


--
-- Name: add_item_locations(text, text, text, integer, bytea, integer, integer); Type: FUNCTION; Schema: mu_runtime; Owner: -
--

CREATE FUNCTION mu_runtime.add_item_locations(kind text, name text, account text, bank_number integer, payload bytea, slots integer, version integer) RETURNS void
    LANGUAGE plpgsql
    SET search_path TO 'pg_catalog'
    AS $$
    BEGIN
      INSERT INTO mu_runtime.item_serials(serial)
        SELECT DISTINCT s.serial FROM mu_runtime.item_blob_locations(payload,slots,version) s ORDER BY s.serial
        ON CONFLICT (serial) DO NOTHING;
      INSERT INTO mu_runtime.item_locations(container,owner,account_id,bank,slot,serial)
        SELECT kind,name,account,bank_number,s.slot,s.serial FROM mu_runtime.item_blob_locations(payload,slots,version) s;
    END $$;


--
-- Name: blob_serials(bytea, integer); Type: FUNCTION; Schema: mu_runtime; Owner: -
--

CREATE FUNCTION mu_runtime.blob_serials(payload bytea, slots integer) RETURNS TABLE(serial bigint)
    LANGUAGE plpgsql IMMUTABLE
    SET search_path TO 'pg_catalog'
    AS $$
    DECLARE at integer; number bigint;
    BEGIN
      IF payload IS NULL OR octet_length(payload) = 0 THEN RETURN; END IF;
      IF octet_length(payload) <> slots * 10 THEN
        RAISE EXCEPTION 'Unsupported legacy item blob size' USING ERRCODE = '22023';
      END IF;
      FOR at IN 0..slots-1 LOOP
        IF get_byte(payload, at*10) = 255 AND (get_byte(payload, at*10+7) & 128) <> 0 THEN CONTINUE; END IF;
        number := get_byte(payload, at*10+3)::bigint * 16777216 + get_byte(payload, at*10+4)::bigint * 65536 + get_byte(payload, at*10+5)::bigint * 256 + get_byte(payload, at*10+6);
        IF number > 0 AND number < 4294967295 THEN serial := number; RETURN NEXT; END IF;
      END LOOP;
    END $$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: warehouse; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.warehouse (
    "AccountID" character varying(10) NOT NULL,
    "Items" bytea,
    "Money" integer,
    "EndUseDate" timestamp(0) without time zone,
    "DbVersion" smallint,
    pw smallint,
    "MultiVault" integer DEFAULT 1 NOT NULL,
    "Items00" bytea,
    "Items01" bytea,
    "Items02" bytea,
    "Items03" bytea,
    "Items04" bytea,
    "Items05" bytea,
    "Items06" bytea,
    "Items07" bytea,
    "Items08" bytea,
    "Items09" bytea,
    "Items10" bytea,
    CONSTRAINT "warehouse_DbVersion_check" CHECK ((("DbVersion" >= 0) AND ("DbVersion" <= 255))),
    CONSTRAINT "warehouse_Items00_check" CHECK ((octet_length("Items00") <= 1200)),
    CONSTRAINT "warehouse_Items01_check" CHECK ((octet_length("Items01") <= 1200)),
    CONSTRAINT "warehouse_Items02_check" CHECK ((octet_length("Items02") <= 1200)),
    CONSTRAINT "warehouse_Items03_check" CHECK ((octet_length("Items03") <= 1200)),
    CONSTRAINT "warehouse_Items04_check" CHECK ((octet_length("Items04") <= 1200)),
    CONSTRAINT "warehouse_Items05_check" CHECK ((octet_length("Items05") <= 1200)),
    CONSTRAINT "warehouse_Items06_check" CHECK ((octet_length("Items06") <= 1200)),
    CONSTRAINT "warehouse_Items07_check" CHECK ((octet_length("Items07") <= 1200)),
    CONSTRAINT "warehouse_Items08_check" CHECK ((octet_length("Items08") <= 1200)),
    CONSTRAINT "warehouse_Items09_check" CHECK ((octet_length("Items09") <= 1200)),
    CONSTRAINT "warehouse_Items10_check" CHECK ((octet_length("Items10") <= 1200)),
    CONSTRAINT "warehouse_Items_check" CHECK ((octet_length("Items") <= 1200))
);


--
-- Name: index_warehouse_items(public.warehouse); Type: FUNCTION; Schema: mu_runtime; Owner: -
--

CREATE FUNCTION mu_runtime.index_warehouse_items(w public.warehouse) RETURNS void
    LANGUAGE plpgsql
    SET search_path TO 'pg_catalog'
    AS $$
    DECLARE b record;
    BEGIN
      FOR b IN SELECT * FROM mu_runtime.warehouse_item_banks(w) LOOP
        IF b.is_snapshot THEN
          INSERT INTO mu_runtime.item_serials(serial)
            SELECT DISTINCT s.serial FROM mu_runtime.item_blob_locations(b.payload,120,w."DbVersion"::integer) s ORDER BY s.serial
            ON CONFLICT (serial) DO NOTHING;
        ELSE
          PERFORM mu_runtime.add_item_locations('warehouse',w."AccountID",w."AccountID",b.bank_number,b.payload,120,w."DbVersion"::integer);
        END IF;
      END LOOP;
    END $$;


--
-- Name: item_blob_locations(bytea, integer, integer); Type: FUNCTION; Schema: mu_runtime; Owner: -
--

CREATE FUNCTION mu_runtime.item_blob_locations(payload bytea, slots integer, version integer) RETURNS TABLE(slot smallint, serial bigint)
    LANGUAGE plpgsql IMMUTABLE
    SET search_path TO 'pg_catalog'
    AS $$
    DECLARE at integer; number bigint;
    BEGIN
      IF payload IS NULL OR octet_length(payload)=0 THEN RETURN; END IF;
      IF slots NOT IN (76,120) OR octet_length(payload)<>slots*10 THEN
        RAISE EXCEPTION 'Unsupported legacy item blob size' USING ERRCODE='22023'; END IF;
      IF payload=decode(repeat('ff',slots*10),'hex') THEN RETURN; END IF;
      IF version IS DISTINCT FROM 1 THEN
        RAISE EXCEPTION 'Convert legacy item encoding before location tracking' USING ERRCODE='22023'; END IF;
      FOR at IN 0..slots-1 LOOP
        IF get_byte(payload,at*10)=255 AND (get_byte(payload,at*10+7)&128)<>0 THEN CONTINUE; END IF;
        number:=get_byte(payload,at*10+3)::bigint*16777216 + get_byte(payload,at*10+4)::bigint*65536 + get_byte(payload,at*10+5)::bigint*256 + get_byte(payload,at*10+6);
        IF number>0 AND number<4294967295 THEN slot:=at; serial:=number; RETURN NEXT; END IF;
      END LOOP;
    END $$;


--
-- Name: reserve_item_serial(uuid); Type: FUNCTION; Schema: mu_runtime; Owner: -
--

CREATE FUNCTION mu_runtime.reserve_item_serial(operation uuid DEFAULT gen_random_uuid()) RETURNS bigint
    LANGUAGE plpgsql
    SET search_path TO 'pg_catalog', 'mu_runtime'
    AS $$
    DECLARE candidate bigint;
    BEGIN
      IF operation IS NULL THEN RAISE EXCEPTION 'Missing serial operation' USING ERRCODE='22004'; END IF;
      LOOP
        candidate := nextval('mu_runtime.item_serial_sequence');
        INSERT INTO mu_runtime.item_serials(serial,operation_id) VALUES(candidate,operation) ON CONFLICT (serial) DO NOTHING;
        IF FOUND THEN RETURN candidate; END IF;
      END LOOP;
    END $$;


--
-- Name: track_character_items(); Type: FUNCTION; Schema: mu_runtime; Owner: -
--

CREATE FUNCTION mu_runtime.track_character_items() RETURNS trigger
    LANGUAGE plpgsql
    SET search_path TO 'pg_catalog'
    AS $$
    BEGIN
      IF TG_OP<>'INSERT' THEN
        DELETE FROM mu_runtime.item_locations WHERE container='Character' AND owner=OLD."Name";
      END IF;
      IF TG_OP<>'DELETE' THEN
        PERFORM mu_runtime.add_item_locations('Character',NEW."Name",NEW."AccountID",-1,NEW."Inventory",76,NEW."DbVersion"::integer);
      END IF;
      RETURN NULL;
    END $$;


--
-- Name: track_ground_item(); Type: FUNCTION; Schema: mu_runtime; Owner: -
--

CREATE FUNCTION mu_runtime.track_ground_item() RETURNS trigger
    LANGUAGE plpgsql
    SET search_path TO 'pg_catalog'
    AS $$
    DECLARE number bigint;
    BEGIN
      IF TG_OP<>'INSERT' THEN DELETE FROM mu_runtime.item_locations WHERE container='ground' AND owner=OLD.ground_id::text;END IF;
      IF TG_OP<>'DELETE' THEN
        number:=get_byte(NEW.item,3)::bigint*16777216+get_byte(NEW.item,4)::bigint*65536+get_byte(NEW.item,5)::bigint*256+get_byte(NEW.item,6);
        IF number>0 AND number<4294967295 THEN
          INSERT INTO mu_runtime.item_serials(serial) VALUES(number) ON CONFLICT(serial) DO NOTHING;
          INSERT INTO mu_runtime.item_locations(container,owner,account_id,bank,slot,serial)
            VALUES('ground',NEW.ground_id::text,NEW.created_account,NEW.map_id,NEW.slot,number);
        END IF;
      END IF;RETURN NULL;
    END $$;


--
-- Name: track_warehouse_bank_epoch(); Type: FUNCTION; Schema: mu_runtime; Owner: -
--

CREATE FUNCTION mu_runtime.track_warehouse_bank_epoch() RETURNS trigger
    LANGUAGE plpgsql
    SET search_path TO 'pg_catalog'
    AS $$
    BEGIN
      IF TG_OP='UPDATE' AND NEW."MultiVault"=OLD."MultiVault" AND
        lower(NEW."AccountID" COLLATE "C")=lower(OLD."AccountID" COLLATE "C") THEN RETURN NULL; END IF;
      IF TG_OP<>'INSERT' THEN
        DELETE FROM mu_runtime.warehouse_bank_epochs WHERE account_id=lower(OLD."AccountID" COLLATE "C");
      END IF;
      IF TG_OP<>'DELETE' THEN
        INSERT INTO mu_runtime.warehouse_bank_epochs(account_id)
          VALUES(lower(NEW."AccountID" COLLATE "C"));
      END IF;
      RETURN NULL;
    END $$;


--
-- Name: track_warehouse_items(); Type: FUNCTION; Schema: mu_runtime; Owner: -
--

CREATE FUNCTION mu_runtime.track_warehouse_items() RETURNS trigger
    LANGUAGE plpgsql
    SET search_path TO 'pg_catalog'
    AS $$
    BEGIN
      IF TG_OP<>'INSERT' THEN
        DELETE FROM mu_runtime.item_locations WHERE container='warehouse' AND owner=OLD."AccountID";
      END IF;
      IF TG_OP<>'DELETE' THEN
        PERFORM mu_runtime.index_warehouse_items(NEW::public.warehouse);
      END IF;
      RETURN NULL;
    END $$;


--
-- Name: warehouse_item_banks(public.warehouse); Type: FUNCTION; Schema: mu_runtime; Owner: -
--

CREATE FUNCTION mu_runtime.warehouse_item_banks(w public.warehouse) RETURNS TABLE(bank_number integer, column_name text, payload bytea, is_snapshot boolean)
    LANGUAGE plpgsql IMMUTABLE STRICT
    SET search_path TO 'pg_catalog'
    AS $$
    BEGIN
      IF w."MultiVault" NOT BETWEEN 0 AND 10 THEN
        RAISE EXCEPTION 'Unsupported warehouse bank selector' USING ERRCODE='22023'; END IF;
      RETURN QUERY SELECT w."MultiVault",'Items'::text,w."Items",false
      UNION ALL SELECT b.n,b.c,b.p,b.n=w."MultiVault" FROM (VALUES
        (0,'Items00',w."Items00"),(1,'Items01',w."Items01"),(2,'Items02',w."Items02"),
        (3,'Items03',w."Items03"),(4,'Items04',w."Items04"),(5,'Items05',w."Items05"),
        (6,'Items06',w."Items06"),(7,'Items07',w."Items07"),(8,'Items08',w."Items08"),
        (9,'Items09',w."Items09"),(10,'Items10',w."Items10")) b(n,c,p);
    END $$;


--
-- Name: WZ_GetItemSerial(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public."WZ_GetItemSerial"() RETURNS bigint
    LANGUAGE sql
    SET search_path TO 'pg_catalog'
    AS $$SELECT mu_runtime.reserve_item_serial()$$;


--
-- Name: account; Type: TABLE; Schema: mu_admin; Owner: -
--

CREATE TABLE mu_admin.account (
    account character varying(10) NOT NULL,
    note character varying(1000) DEFAULT ''::character varying NOT NULL,
    blocked_until timestamp with time zone
);


--
-- Name: journal; Type: TABLE; Schema: mu_admin; Owner: -
--

CREATE TABLE mu_admin.journal (
    id bigint NOT NULL,
    at timestamp with time zone NOT NULL,
    address character varying(64) NOT NULL,
    action character varying(32) NOT NULL,
    ok boolean NOT NULL,
    target character varying(50) DEFAULT ''::character varying NOT NULL,
    detail character varying(600) DEFAULT ''::character varying NOT NULL
);


--
-- Name: journal_id_seq; Type: SEQUENCE; Schema: mu_admin; Owner: -
--

CREATE SEQUENCE mu_admin.journal_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_id_seq; Type: SEQUENCE OWNED BY; Schema: mu_admin; Owner: -
--

ALTER SEQUENCE mu_admin.journal_id_seq OWNED BY mu_admin.journal.id;


--
-- Name: fruit_points; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.fruit_points (
    character_name character varying(50) NOT NULL,
    resets integer NOT NULL,
    grand_resets integer NOT NULL,
    points integer NOT NULL
);


--
-- Name: ground_items; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.ground_items (
    ground_id uuid NOT NULL,
    map_id smallint NOT NULL,
    slot smallint NOT NULL,
    x smallint NOT NULL,
    y smallint NOT NULL,
    item bytea,
    created_account character varying(10) NOT NULL,
    owner_account character varying(10),
    owner_name character varying(10),
    loot_until timestamp with time zone NOT NULL,
    expires_at timestamp with time zone NOT NULL,
    money integer,
    CONSTRAINT ground_items_check CHECK (((owner_account IS NULL) = (owner_name IS NULL))),
    CONSTRAINT ground_items_item_check CHECK ((octet_length(item) = 10)),
    CONSTRAINT ground_items_item_check1 CHECK ((NOT ((get_byte(item, 0) = 255) AND ((get_byte(item, 7) & 128) <> 0)))),
    CONSTRAINT ground_items_map_id_check CHECK (((map_id >= 0) AND (map_id <= 16))),
    CONSTRAINT ground_items_slot_check CHECK (((slot >= 0) AND (slot <= 299))),
    CONSTRAINT ground_items_x_check CHECK (((x >= 0) AND (x <= 255))),
    CONSTRAINT ground_items_y_check CHECK (((y >= 0) AND (y <= 255))),
    CONSTRAINT ground_payload CHECK ((((item IS NOT NULL) AND (money IS NULL)) OR ((item IS NULL) AND (money IS NOT NULL) AND ((money >= 1) AND (money <= 2147483647)) AND (owner_account IS NULL))))
);


--
-- Name: ground_rewards; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.ground_rewards (
    source_id integer NOT NULL,
    owner_id uuid NOT NULL,
    generation integer NOT NULL,
    request uuid NOT NULL,
    digest bytea NOT NULL,
    result jsonb NOT NULL,
    CONSTRAINT ground_rewards_digest_check CHECK ((octet_length(digest) = 32)),
    CONSTRAINT ground_rewards_generation_check CHECK (((generation >= 1) AND (generation <= 2147483647))),
    CONSTRAINT ground_rewards_source_id_check CHECK (((source_id >= 0) AND (source_id <= 4799)))
);


--
-- Name: ground_world; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.ground_world (
    singleton integer NOT NULL,
    owner_id uuid NOT NULL,
    revision integer DEFAULT 0 NOT NULL,
    cursors jsonb DEFAULT '{}'::jsonb NOT NULL,
    CONSTRAINT ground_world_revision_check CHECK ((revision >= 0)),
    CONSTRAINT ground_world_singleton_check CHECK ((singleton = 0))
);


--
-- Name: item_locations; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.item_locations (
    container text NOT NULL,
    owner character varying(50) NOT NULL,
    account_id character varying(10) NOT NULL,
    bank smallint NOT NULL,
    slot smallint NOT NULL,
    serial bigint NOT NULL,
    CONSTRAINT item_location_bounds CHECK ((((container = 'Character'::text) AND (bank = '-1'::integer) AND ((slot >= 0) AND (slot <= 75))) OR ((container = 'warehouse'::text) AND ((bank >= 0) AND (bank <= 10)) AND ((slot >= 0) AND (slot <= 119))) OR ((container = 'ground'::text) AND ((bank >= 0) AND (bank <= 16)) AND ((slot >= 0) AND (slot <= 299))))),
    CONSTRAINT item_locations_container_check CHECK ((container = ANY (ARRAY['Character'::text, 'warehouse'::text, 'ground'::text])))
);


--
-- Name: item_serial_sequence; Type: SEQUENCE; Schema: mu_runtime; Owner: -
--

CREATE SEQUENCE mu_runtime.item_serial_sequence
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    MAXVALUE 2147483647
    CACHE 1;


--
-- Name: item_serials; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.item_serials (
    serial bigint NOT NULL,
    operation_id uuid,
    reserved_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT item_serial_range_check CHECK (((serial >= 1) AND (serial <= '4294967294'::bigint)))
);


--
-- Name: knex_migrations; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.knex_migrations (
    id integer NOT NULL,
    name character varying(255),
    batch integer,
    migration_time timestamp with time zone
);


--
-- Name: knex_migrations_id_seq; Type: SEQUENCE; Schema: mu_runtime; Owner: -
--

CREATE SEQUENCE mu_runtime.knex_migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: knex_migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: mu_runtime; Owner: -
--

ALTER SEQUENCE mu_runtime.knex_migrations_id_seq OWNED BY mu_runtime.knex_migrations.id;


--
-- Name: knex_migrations_lock; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.knex_migrations_lock (
    index integer NOT NULL,
    is_locked integer
);


--
-- Name: knex_migrations_lock_index_seq; Type: SEQUENCE; Schema: mu_runtime; Owner: -
--

CREATE SEQUENCE mu_runtime.knex_migrations_lock_index_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: knex_migrations_lock_index_seq; Type: SEQUENCE OWNED BY; Schema: mu_runtime; Owner: -
--

ALTER SEQUENCE mu_runtime.knex_migrations_lock_index_seq OWNED BY mu_runtime.knex_migrations_lock.index;


--
-- Name: session_leases; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.session_leases (
    account_id character varying(10) NOT NULL,
    owner_id uuid NOT NULL,
    connection_id uuid NOT NULL,
    token_hash bytea NOT NULL,
    expires_at timestamp with time zone NOT NULL,
    character_name character varying(50),
    character_epoch uuid,
    position_revision integer DEFAULT 0 NOT NULL,
    inventory_revision integer DEFAULT 0 NOT NULL,
    item_operation_id uuid,
    item_operation_hash bytea,
    item_operation_result jsonb,
    vault_authorization bytea,
    CONSTRAINT session_inventory_revision_check CHECK ((inventory_revision >= 0)),
    CONSTRAINT session_leases_token_hash_check CHECK ((octet_length(token_hash) = 32))
);


--
-- Name: vault_security; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.vault_security (
    account_id character varying(10) NOT NULL,
    failures integer DEFAULT 0 NOT NULL,
    blocked_until timestamp with time zone,
    last_request uuid,
    last_hash bytea,
    last_result jsonb,
    CONSTRAINT vault_security_failures_check CHECK (((failures >= 0) AND (failures <= 4)))
);


--
-- Name: warehouse_bank_epochs; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.warehouse_bank_epochs (
    account_id character varying(10) NOT NULL,
    epoch uuid DEFAULT gen_random_uuid() NOT NULL
);


--
-- Name: AccountCharacter; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."AccountCharacter" (
    "Number" integer NOT NULL,
    "Id" character varying(10) NOT NULL,
    "GameID1" character varying(10),
    "GameID2" character varying(10),
    "GameID3" character varying(10),
    "GameID4" character varying(10),
    "GameID5" character varying(10),
    "GameIDC" character varying(10)
);


--
-- Name: AccountCharacter_Number_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."AccountCharacter" ALTER COLUMN "Number" ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public."AccountCharacter_Number_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: Character; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."Character" (
    "AccountID" character varying(10) NOT NULL,
    "Name" character varying(50) NOT NULL,
    "cLevel" smallint,
    "LevelUpPoint" integer,
    "Class" smallint,
    "Experience" integer,
    "Strength" smallint,
    "Dexterity" smallint,
    "Vitality" smallint,
    "Energy" smallint,
    "Inventory" bytea,
    "MagicList" bytea,
    "Money" integer,
    "Life" real,
    "MaxLife" real,
    "Mana" real,
    "MaxMana" real,
    "MapNumber" smallint,
    "MapPosX" smallint,
    "MapPosY" smallint,
    "MapDir" smallint,
    "PkCount" integer DEFAULT 0,
    "PkLevel" integer DEFAULT 3,
    "PkTime" integer,
    "MDate" timestamp(0) without time zone,
    "LDate" timestamp(0) without time zone,
    "CtlCode" smallint,
    "DbVersion" smallint,
    "Quest" bytea,
    "Resets" integer DEFAULT 0 NOT NULL,
    "IsMarried" integer DEFAULT 0 NOT NULL,
    "MarryName" character varying(10),
    "QuestNumber" integer DEFAULT 0 NOT NULL,
    "QuestMonsters" integer DEFAULT 0 NOT NULL,
    "QuestInCurse" integer DEFAULT 0 NOT NULL,
    "BanPost" integer DEFAULT 0 NOT NULL,
    "GrandResets" integer DEFAULT 0 NOT NULL,
    "SkyEventWins" integer DEFAULT 0 NOT NULL,
    "IsVip" integer DEFAULT 0 NOT NULL,
    "VipExpirationTime" integer DEFAULT 0 NOT NULL,
    CONSTRAINT "Character_Class_check" CHECK ((("Class" >= 0) AND ("Class" <= 255))),
    CONSTRAINT "Character_CtlCode_check" CHECK ((("CtlCode" >= 0) AND ("CtlCode" <= 255))),
    CONSTRAINT "Character_DbVersion_check" CHECK ((("DbVersion" >= 0) AND ("DbVersion" <= 255))),
    CONSTRAINT "Character_Inventory_check" CHECK ((octet_length("Inventory") <= 760)),
    CONSTRAINT "Character_MagicList_check" CHECK ((octet_length("MagicList") <= 60)),
    CONSTRAINT "Character_MapDir_check" CHECK ((("MapDir" >= 0) AND ("MapDir" <= 255))),
    CONSTRAINT "Character_Quest_check" CHECK ((octet_length("Quest") <= 50))
);


--
-- Name: EVENT_INFO; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."EVENT_INFO" (
    "Server" smallint NOT NULL,
    "Square" smallint NOT NULL,
    "AccountID" character varying(10) NOT NULL,
    "CharacterName" character varying(10) NOT NULL,
    "Class" smallint NOT NULL,
    "Point" integer NOT NULL,
    CONSTRAINT "EVENT_INFO_Class_check" CHECK ((("Class" >= 0) AND ("Class" <= 255))),
    CONSTRAINT "EVENT_INFO_Server_check" CHECK ((("Server" >= 0) AND ("Server" <= 255))),
    CONSTRAINT "EVENT_INFO_Square_check" CHECK ((("Square" >= 0) AND ("Square" <= 255)))
);


--
-- Name: EVENT_INFO_BC; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."EVENT_INFO_BC" (
    "Server" smallint NOT NULL,
    "Bridge" smallint NOT NULL,
    "AccountID" character varying(10) NOT NULL,
    "CharacterName" character varying(10) NOT NULL,
    "Class" smallint NOT NULL,
    "Point" integer NOT NULL,
    "PlayCount" integer DEFAULT 1 NOT NULL,
    CONSTRAINT "EVENT_INFO_BC_Bridge_check" CHECK ((("Bridge" >= 0) AND ("Bridge" <= 255))),
    CONSTRAINT "EVENT_INFO_BC_Class_check" CHECK ((("Class" >= 0) AND ("Class" <= 255)))
);


--
-- Name: EventRanking; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."EventRanking" (
    "CharacterName" character varying(10) NOT NULL,
    "AccountID" character varying(10) NOT NULL,
    "Event" character varying(4) NOT NULL,
    "Level" smallint NOT NULL,
    "Points" integer DEFAULT 0 NOT NULL,
    "Wins" integer DEFAULT 0 NOT NULL,
    "Plays" integer DEFAULT 0 NOT NULL
);


--
-- Weekly contest and server firsts (server migration 045)
--

CREATE TABLE public."EventRankingWeek" (
    "CharacterName" character varying(10) NOT NULL,
    "AccountID" character varying(10) NOT NULL,
    "Event" character varying(4) NOT NULL,
    "Level" smallint NOT NULL,
    "Points" integer DEFAULT 0 NOT NULL,
    "Wins" integer DEFAULT 0 NOT NULL,
    "Plays" integer DEFAULT 0 NOT NULL,
    PRIMARY KEY ("CharacterName", "Event", "Level")
);

CREATE TABLE public."WeeklyContest" (
    "Event" character varying(4) NOT NULL PRIMARY KEY,
    "StartedAt" timestamp with time zone NOT NULL
);

CREATE TABLE public."WeeklyContestWinner" (
    "Id" serial PRIMARY KEY,
    "Event" character varying(4) NOT NULL,
    "StartedAt" timestamp with time zone NOT NULL,
    "EndedAt" timestamp with time zone NOT NULL,
    "Rank" smallint NOT NULL,
    "CharacterName" character varying(10) NOT NULL,
    "AccountID" character varying(10) NOT NULL,
    "Points" integer NOT NULL,
    "Wins" integer NOT NULL,
    "Credits" integer NOT NULL
);

CREATE TABLE public."EventRankingHistory" (
    "Id" serial PRIMARY KEY,
    "Event" character varying(4) NOT NULL,
    "Level" smallint NOT NULL,
    "CharacterName" character varying(10) NOT NULL,
    "AccountID" character varying(10) NOT NULL,
    "Points" integer NOT NULL,
    "Wins" integer NOT NULL,
    "Plays" integer NOT NULL,
    "StartedAt" timestamp with time zone NOT NULL,
    "EndedAt" timestamp with time zone NOT NULL
);

CREATE TABLE public."ServerFirst" (
    "Goal" character varying(32) NOT NULL PRIMARY KEY,
    "Title" character varying(64) NOT NULL,
    "CharacterName" character varying(10) NOT NULL,
    "AccountID" character varying(10) NOT NULL,
    "Credits" integer NOT NULL,
    "AchievedAt" timestamp with time zone NOT NULL
);


--
-- Name: GameServerInfo; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."GameServerInfo" (
    "Number" integer NOT NULL,
    "ItemCount" integer,
    "ZenCount" integer
);


--
-- Name: Guild; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."Guild" (
    "G_Name" character varying(50) NOT NULL,
    "G_Mark" bytea,
    "G_Score" integer DEFAULT 0,
    "G_Master" character varying(10),
    "G_Count" integer,
    "G_Notice" character varying(60),
    "Number" integer NOT NULL,
    CONSTRAINT "Guild_G_Mark_check" CHECK ((octet_length("G_Mark") <= 32))
);


--
-- Name: GuildMember; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."GuildMember" (
    "Name" character varying(10) NOT NULL,
    "G_Name" character varying(50) NOT NULL,
    "G_Level" smallint,
    CONSTRAINT "GuildMember_G_Level_check" CHECK ((("G_Level" >= 0) AND ("G_Level" <= 255)))
);


--
-- Name: Guild_Number_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."Guild" ALTER COLUMN "Number" ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public."Guild_Number_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: IP_INFO; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."IP_INFO" (
    ip_address character(10),
    jongyang_guid character(15)
);


--
-- Name: JoinLog; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."JoinLog" (
    servername character(10),
    id character(10),
    state character(10),
    ip character(10),
    sdatetime character(10),
    edatetime character(10)
);


--
-- Name: MEMB_CREDITS; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."MEMB_CREDITS" (
    memb___id character varying(10) NOT NULL,
    credits integer DEFAULT 0 NOT NULL
);


--
-- Name: MEMB_INFO; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."MEMB_INFO" (
    memb_guid integer NOT NULL,
    memb___id character varying(10) NOT NULL,
    memb__pwd character varying(60) NOT NULL,
    memb_name character varying(10) NOT NULL,
    sno__numb character varying(13) NOT NULL,
    post_code character varying(6),
    addr_info character varying(50),
    addr_deta character varying(50),
    tel__numb character varying(20),
    phon_numb character varying(15),
    mail_addr character varying(50),
    fpas_ques character varying(50),
    fpas_answ character varying(50),
    job__code character varying(2),
    appl_days timestamp(0) without time zone,
    modi_days timestamp(0) without time zone,
    out__days timestamp(0) without time zone,
    true_days timestamp(0) without time zone,
    mail_chek character varying(1),
    bloc_code character varying(1) NOT NULL,
    ctl1_code character varying(1) NOT NULL,
    "IsVip" integer DEFAULT 0 NOT NULL,
    "VipExpirationTime" integer DEFAULT 0 NOT NULL
);


--
-- Name: MEMB_INFO_memb_guid_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."MEMB_INFO" ALTER COLUMN memb_guid ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public."MEMB_INFO_memb_guid_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: MEMB_STAT; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."MEMB_STAT" (
    memb___id character varying(10) NOT NULL,
    "ConnectStat" smallint,
    "ServerName" character varying(20),
    "IP" character varying(15),
    "ConnectTM" timestamp(0) without time zone DEFAULT LOCALTIMESTAMP,
    "DisConnectTM" timestamp(0) without time zone DEFAULT LOCALTIMESTAMP,
    CONSTRAINT "MEMB_STAT_ConnectStat_check" CHECK ((("ConnectStat" >= 0) AND ("ConnectStat" <= 255)))
);


--
-- Name: OptionData; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."OptionData" (
    "Name" character varying(10) NOT NULL,
    "SkillKey" bytea,
    "GameOption" smallint,
    "Qkey" smallint,
    "Wkey" smallint,
    "Ekey" smallint,
    "ChatWindow" smallint,
    CONSTRAINT "OptionData_ChatWindow_check" CHECK ((("ChatWindow" >= 0) AND ("ChatWindow" <= 255))),
    CONSTRAINT "OptionData_Ekey_check" CHECK ((("Ekey" >= 0) AND ("Ekey" <= 255))),
    CONSTRAINT "OptionData_GameOption_check" CHECK ((("GameOption" >= 0) AND ("GameOption" <= 255))),
    CONSTRAINT "OptionData_Qkey_check" CHECK ((("Qkey" >= 0) AND ("Qkey" <= 255))),
    CONSTRAINT "OptionData_SkillKey_check" CHECK ((octet_length("SkillKey") = 10)),
    CONSTRAINT "OptionData_Wkey_check" CHECK ((("Wkey" >= 0) AND ("Wkey" <= 255)))
);


--
-- Name: T_BLOOD_CASTLE; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."T_BLOOD_CASTLE" (
    "AccountID" character varying(10) NOT NULL,
    "StoneCount" integer DEFAULT 0 NOT NULL,
    "Check_Code" integer DEFAULT 0 NOT NULL
);


--
-- Name: T_Bill_Section; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."T_Bill_Section" (
    "Bill_Start_Date" character(10),
    "Bill_End_Date" character(10)
);


--
-- Name: T_Event_Barunson; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."T_Event_Barunson" (
    "Event_Guid" integer NOT NULL,
    "Memb_Id" character varying(30) NOT NULL,
    "Event_No" character(1) NOT NULL,
    "Random_No" integer NOT NULL,
    "Result" character(1) NOT NULL,
    "Ip_Address" character varying(15) NOT NULL,
    appl_days timestamp(3) without time zone NOT NULL
);


--
-- Name: T_Event_Barunson_Event_Guid_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."T_Event_Barunson" ALTER COLUMN "Event_Guid" ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public."T_Event_Barunson_Event_Guid_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: T_MU2003_EVENT; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."T_MU2003_EVENT" (
    "AccountID" character varying(50) NOT NULL,
    "EventChips" smallint DEFAULT 0 NOT NULL,
    "MuttoIndex" integer DEFAULT '-1'::integer NOT NULL,
    "MuttoNumber" integer DEFAULT 0 NOT NULL,
    "Check_Code" character(1) DEFAULT 0 NOT NULL
);


--
-- Name: USE_TIME; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."USE_TIME" (
    use_minute character(10),
    use_month character(10),
    use_year character(10),
    jongyang_guid character(10)
);


--
-- Name: VI_CURR_INFO; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."VI_CURR_INFO" (
    ends_days character varying(8),
    chek_code character varying(1) NOT NULL,
    used_time integer,
    memb___id character varying(10) NOT NULL,
    memb_name character varying(10) NOT NULL,
    memb_guid integer NOT NULL,
    sno__numb character varying(13) NOT NULL,
    "Bill_Section" integer,
    "Bill_Value" integer,
    "Bill_Hour" integer,
    "Surplus_Point" integer,
    "Surplus_Minute" timestamp(3) without time zone,
    "Increase_Days" integer
);


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.migrations ALTER COLUMN id ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public.migrations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: muweb_items_97d_99i; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.muweb_items_97d_99i (
    uid integer NOT NULL,
    id integer NOT NULL,
    type integer NOT NULL,
    ex_type integer NOT NULL,
    name character varying(51) NOT NULL,
    credits integer NOT NULL,
    "X" integer,
    "Y" integer,
    luck integer,
    skill integer,
    "hasLevel" integer,
    default_durability integer,
    "hasOption" integer NOT NULL,
    "optionType" integer NOT NULL,
    category integer DEFAULT 14 NOT NULL,
    "stickLevel" integer DEFAULT 0 NOT NULL,
    maxitop integer DEFAULT 0 NOT NULL,
    maxitlv integer DEFAULT 0 NOT NULL,
    maxitxl integer DEFAULT 0 NOT NULL
);


--
-- Name: muweb_items_97d_99i_uid_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.muweb_items_97d_99i ALTER COLUMN uid ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public.muweb_items_97d_99i_uid_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: muweb_settings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.muweb_settings (
    id bigint NOT NULL,
    setting_key character varying(255) NOT NULL,
    setting_value text NOT NULL,
    created_at timestamp(3) without time zone,
    updated_at timestamp(3) without time zone
);


--
-- Name: muweb_settings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.muweb_settings ALTER COLUMN id ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public.muweb_settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: journal id; Type: DEFAULT; Schema: mu_admin; Owner: -
--

ALTER TABLE ONLY mu_admin.journal ALTER COLUMN id SET DEFAULT nextval('mu_admin.journal_id_seq'::regclass);


--
-- Name: knex_migrations id; Type: DEFAULT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.knex_migrations ALTER COLUMN id SET DEFAULT nextval('mu_runtime.knex_migrations_id_seq'::regclass);


--
-- Name: knex_migrations_lock index; Type: DEFAULT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.knex_migrations_lock ALTER COLUMN index SET DEFAULT nextval('mu_runtime.knex_migrations_lock_index_seq'::regclass);


--
-- Name: account account_pkey; Type: CONSTRAINT; Schema: mu_admin; Owner: -
--

ALTER TABLE ONLY mu_admin.account
    ADD CONSTRAINT account_pkey PRIMARY KEY (account);


--
-- Name: journal journal_pkey; Type: CONSTRAINT; Schema: mu_admin; Owner: -
--

ALTER TABLE ONLY mu_admin.journal
    ADD CONSTRAINT journal_pkey PRIMARY KEY (id);


--
-- Name: fruit_points fruit_points_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.fruit_points
    ADD CONSTRAINT fruit_points_pkey PRIMARY KEY (character_name);


--
-- Name: ground_items ground_items_map_id_slot_key; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.ground_items
    ADD CONSTRAINT ground_items_map_id_slot_key UNIQUE (map_id, slot);


--
-- Name: ground_items ground_items_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.ground_items
    ADD CONSTRAINT ground_items_pkey PRIMARY KEY (ground_id);


--
-- Name: ground_rewards ground_rewards_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.ground_rewards
    ADD CONSTRAINT ground_rewards_pkey PRIMARY KEY (source_id);


--
-- Name: ground_world ground_world_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.ground_world
    ADD CONSTRAINT ground_world_pkey PRIMARY KEY (singleton);


--
-- Name: item_locations item_location_serial_unique; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.item_locations
    ADD CONSTRAINT item_location_serial_unique UNIQUE (serial) DEFERRABLE INITIALLY DEFERRED;


--
-- Name: item_locations item_locations_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.item_locations
    ADD CONSTRAINT item_locations_pkey PRIMARY KEY (container, owner, bank, slot);


--
-- Name: item_serials item_serials_operation_id_unique; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.item_serials
    ADD CONSTRAINT item_serials_operation_id_unique UNIQUE (operation_id);


--
-- Name: item_serials item_serials_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.item_serials
    ADD CONSTRAINT item_serials_pkey PRIMARY KEY (serial);


--
-- Name: knex_migrations_lock knex_migrations_lock_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.knex_migrations_lock
    ADD CONSTRAINT knex_migrations_lock_pkey PRIMARY KEY (index);


--
-- Name: knex_migrations knex_migrations_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.knex_migrations
    ADD CONSTRAINT knex_migrations_pkey PRIMARY KEY (id);


--
-- Name: session_leases session_leases_owner_id_connection_id_unique; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.session_leases
    ADD CONSTRAINT session_leases_owner_id_connection_id_unique UNIQUE (owner_id, connection_id);


--
-- Name: session_leases session_leases_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.session_leases
    ADD CONSTRAINT session_leases_pkey PRIMARY KEY (account_id);


--
-- Name: vault_security vault_security_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.vault_security
    ADD CONSTRAINT vault_security_pkey PRIMARY KEY (account_id);


--
-- Name: warehouse_bank_epochs warehouse_bank_epochs_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.warehouse_bank_epochs
    ADD CONSTRAINT warehouse_bank_epochs_pkey PRIMARY KEY (account_id);


--
-- Name: EventRanking EventRanking_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."EventRanking"
    ADD CONSTRAINT "EventRanking_pkey" PRIMARY KEY ("CharacterName", "Event", "Level");


--
-- Name: AccountCharacter PK_AccountCharacter; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."AccountCharacter"
    ADD CONSTRAINT "PK_AccountCharacter" PRIMARY KEY ("Id");


--
-- Name: Character PK_Character; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."Character"
    ADD CONSTRAINT "PK_Character" PRIMARY KEY ("Name");


--
-- Name: EVENT_INFO PK_EVENT_INFO; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."EVENT_INFO"
    ADD CONSTRAINT "PK_EVENT_INFO" PRIMARY KEY ("Server", "Square", "AccountID", "CharacterName");


--
-- Name: EVENT_INFO_BC PK_EVENT_INFO_BC; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."EVENT_INFO_BC"
    ADD CONSTRAINT "PK_EVENT_INFO_BC" PRIMARY KEY ("Server", "Bridge", "AccountID", "CharacterName");


--
-- Name: MEMB_CREDITS PK_MEMB_CREDITS; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."MEMB_CREDITS"
    ADD CONSTRAINT "PK_MEMB_CREDITS" PRIMARY KEY (memb___id);


--
-- Name: MEMB_INFO PK_MEMB_INFO; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."MEMB_INFO"
    ADD CONSTRAINT "PK_MEMB_INFO" PRIMARY KEY (memb___id);


--
-- Name: MEMB_STAT PK_MEMB_STAT; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."MEMB_STAT"
    ADD CONSTRAINT "PK_MEMB_STAT" PRIMARY KEY (memb___id);


--
-- Name: T_BLOOD_CASTLE PK_T_BLOOD_CASTLE; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."T_BLOOD_CASTLE"
    ADD CONSTRAINT "PK_T_BLOOD_CASTLE" PRIMARY KEY ("AccountID");


--
-- Name: T_Event_Barunson PK_T_Event_Barunson; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."T_Event_Barunson"
    ADD CONSTRAINT "PK_T_Event_Barunson" PRIMARY KEY ("Event_Guid", "Memb_Id");


--
-- Name: T_MU2003_EVENT PK_T_MU2003_EVENT_1; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."T_MU2003_EVENT"
    ADD CONSTRAINT "PK_T_MU2003_EVENT_1" PRIMARY KEY ("AccountID");


--
-- Name: VI_CURR_INFO PK_VI_CURR_INFO; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."VI_CURR_INFO"
    ADD CONSTRAINT "PK_VI_CURR_INFO" PRIMARY KEY (memb___id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: muweb_items_97d_99i muweb_items_97d_99i_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.muweb_items_97d_99i
    ADD CONSTRAINT muweb_items_97d_99i_pkey PRIMARY KEY (uid);


--
-- Name: muweb_settings muweb_settings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.muweb_settings
    ADD CONSTRAINT muweb_settings_pkey PRIMARY KEY (id);


--
-- Name: journal_action_id_index; Type: INDEX; Schema: mu_admin; Owner: -
--

CREATE INDEX journal_action_id_index ON mu_admin.journal USING btree (action, id);


--
-- Name: journal_at_index; Type: INDEX; Schema: mu_admin; Owner: -
--

CREATE INDEX journal_at_index ON mu_admin.journal USING btree (at);


--
-- Name: journal_target_id_index; Type: INDEX; Schema: mu_admin; Owner: -
--

CREATE INDEX journal_target_id_index ON mu_admin.journal USING btree (target, id);


--
-- Name: ground_expiry; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX ground_expiry ON mu_runtime.ground_items USING btree (expires_at);


--
-- Name: item_locations_account; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX item_locations_account ON mu_runtime.item_locations USING btree (account_id);


--
-- Name: session_leases_expires_at_index; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX session_leases_expires_at_index ON mu_runtime.session_leases USING btree (expires_at);


--
-- Name: Character_name_identity_key; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX "Character_name_identity_key" ON public."Character" USING btree (lower((("Name")::text COLLATE "C")));


--
-- Name: MEMB_INFO_login_identity_key; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX "MEMB_INFO_login_identity_key" ON public."MEMB_INFO" USING btree (lower(((memb___id)::text COLLATE "C")));


--
-- Name: mu_warehouse_account_unique; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX mu_warehouse_account_unique ON public.warehouse USING btree (lower((("AccountID")::text COLLATE "C")));


--
-- Name: muweb_settings_setting_key_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX muweb_settings_setting_key_index ON public.muweb_settings USING btree (setting_key);


--
-- Name: ground_items track_ground_item; Type: TRIGGER; Schema: mu_runtime; Owner: -
--

CREATE TRIGGER track_ground_item AFTER INSERT OR DELETE OR UPDATE ON mu_runtime.ground_items FOR EACH ROW EXECUTE FUNCTION mu_runtime.track_ground_item();


--
-- Name: Character track_character_items; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER track_character_items AFTER INSERT OR DELETE OR UPDATE OF "Name", "AccountID", "Inventory", "DbVersion" ON public."Character" FOR EACH ROW EXECUTE FUNCTION mu_runtime.track_character_items();


--
-- Name: warehouse track_warehouse_items; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER track_warehouse_items AFTER INSERT OR DELETE OR UPDATE OF "AccountID", "Items", "Items00", "Items01", "Items02", "Items03", "Items04", "Items05", "Items06", "Items07", "Items08", "Items09", "Items10", "DbVersion", "MultiVault" ON public.warehouse FOR EACH ROW EXECUTE FUNCTION mu_runtime.track_warehouse_items();


--
-- Name: warehouse warehouse_bank_epoch; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER warehouse_bank_epoch AFTER INSERT OR DELETE OR UPDATE OF "AccountID", "MultiVault" ON public.warehouse FOR EACH ROW EXECUTE FUNCTION mu_runtime.track_warehouse_bank_epoch();


--
-- Name: fruit_points fruit_points_character_name_foreign; Type: FK CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.fruit_points
    ADD CONSTRAINT fruit_points_character_name_foreign FOREIGN KEY (character_name) REFERENCES public."Character"("Name") ON DELETE CASCADE;


--
-- Name: item_locations item_locations_serial_fkey; Type: FK CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.item_locations
    ADD CONSTRAINT item_locations_serial_fkey FOREIGN KEY (serial) REFERENCES mu_runtime.item_serials(serial);


--
-- Name: session_leases session_leases_account_id_foreign; Type: FK CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.session_leases
    ADD CONSTRAINT session_leases_account_id_foreign FOREIGN KEY (account_id) REFERENCES public."MEMB_INFO"(memb___id) ON DELETE CASCADE;


--
-- Name: vault_security vault_security_account_id_foreign; Type: FK CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.vault_security
    ADD CONSTRAINT vault_security_account_id_foreign FOREIGN KEY (account_id) REFERENCES public."MEMB_INFO"(memb___id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict NpfVJIGj5GqRqhGqi8lWqw1assDb2VVgbHoMxQCVw88g86q7sc3OA5Yr6SNqjp2

