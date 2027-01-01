--
-- PostgreSQL database dump
--

\restrict WByYqNxKJXmWc6gz2EODibT0jRP75LR6faulfdYHVJkFmRp0ueOzffxdOA0ZGAr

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
-- Name: site_password(); Type: FUNCTION; Schema: mu_runtime; Owner: -
--

CREATE FUNCTION mu_runtime.site_password() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
  RAISE EXCEPTION 'password_not_hashed' USING ERRCODE = 'MU002';
END $$;


--
-- Name: WZ_GetItemSerial(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public."WZ_GetItemSerial"() RETURNS integer
    LANGUAGE sql SECURITY DEFINER
    SET search_path TO 'pg_catalog', 'public'
    AS $$ UPDATE "GameServerInfo" SET "ItemCount" = "ItemCount" + 1 WHERE "Number" = 0 RETURNING "ItemCount" $$;


--
-- Name: WZ_WebAddCoins(text, text, bigint, text); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public."WZ_WebAddCoins"(p_account text, p_coin text, p_amount bigint, p_operation_key text) RETURNS TABLE(balance_before integer, balance_after integer, replayed boolean)
    LANGUAGE plpgsql SECURITY DEFINER
    SET search_path TO 'pg_catalog', 'pg_temp'
    AS $$
DECLARE
  most constant bigint := 2000000000;
  who varchar(10);
  receipt mu_runtime.web_coin_receipts%ROWTYPE;
  had bigint;
BEGIN
  IF p_operation_key IS NULL OR length(p_operation_key) NOT BETWEEN 1 AND 100 THEN
    RAISE EXCEPTION 'invalid_operation_key' USING ERRCODE = 'MU014';
  END IF;
  IF p_coin IS NULL OR p_coin NOT IN ('wCoinC', 'wCoinP', 'goblinPoints')
    OR p_amount IS NULL OR p_amount NOT BETWEEN 1 AND most THEN
    RAISE EXCEPTION 'invalid_coin_or_amount' USING ERRCODE = 'MU011';
  END IF;
  -- A second call with this key waits here until the first has ended, and then finds its receipt.
  PERFORM pg_advisory_xact_lock(hashtextextended('web-coins:' || p_operation_key, 0));
  SELECT r.* INTO receipt FROM mu_runtime.web_coin_receipts r WHERE r.operation_key = p_operation_key;
  IF FOUND THEN
    IF lower(receipt.account_id) IS DISTINCT FROM lower(p_account) OR receipt.coin <> p_coin OR receipt.amount <> p_amount THEN
      RAISE EXCEPTION 'operation_key_used' USING ERRCODE = 'MU013';
    END IF;
    RETURN QUERY SELECT receipt.balance_before, receipt.balance_after, true;
    RETURN;
  END IF;
  -- Names differ by more than the case; the coins are kept under the one of MEMB_INFO.
  SELECT m."memb___id" INTO who FROM public."MEMB_INFO" m WHERE lower(m."memb___id") = lower(p_account);
  IF NOT FOUND THEN
    RAISE EXCEPTION 'unknown_account' USING ERRCODE = 'MU010';
  END IF;
  INSERT INTO public."CashShopData" ("AccountID") VALUES (who) ON CONFLICT DO NOTHING;
  SELECT CASE p_coin WHEN 'wCoinC' THEN d."WCoinC" WHEN 'wCoinP' THEN d."WCoinP" ELSE d."GoblinPoint" END INTO had
    FROM public."CashShopData" d WHERE d."AccountID" = who FOR UPDATE;
  IF had + p_amount > most THEN
    RAISE EXCEPTION 'balance_limit' USING ERRCODE = 'MU012';
  END IF;
  UPDATE public."CashShopData" d SET
    "WCoinC" = d."WCoinC" + CASE WHEN p_coin = 'wCoinC' THEN p_amount ELSE 0 END,
    "WCoinP" = d."WCoinP" + CASE WHEN p_coin = 'wCoinP' THEN p_amount ELSE 0 END,
    "GoblinPoint" = d."GoblinPoint" + CASE WHEN p_coin = 'goblinPoints' THEN p_amount ELSE 0 END
    WHERE d."AccountID" = who;
  INSERT INTO mu_runtime.coin_events (kind, account_id, coin, amount, balance)
    VALUES ('website', who, p_coin, p_amount, had + p_amount);
  INSERT INTO mu_runtime.web_coin_receipts (operation_key, account_id, coin, amount, balance_before, balance_after)
    VALUES (p_operation_key, who, p_coin, p_amount, had, had + p_amount);
  RETURN QUERY SELECT had::integer, (had + p_amount)::integer, false;
END $$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: account_notes; Type: TABLE; Schema: mu_admin; Owner: -
--

CREATE TABLE mu_admin.account_notes (
    account_id character varying(10) NOT NULL,
    note character varying(1000) NOT NULL,
    changed_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: journal; Type: TABLE; Schema: mu_admin; Owner: -
--

CREATE TABLE mu_admin.journal (
    id bigint NOT NULL,
    at timestamp with time zone DEFAULT now() NOT NULL,
    actor text NOT NULL,
    action text NOT NULL,
    target text NOT NULL,
    details jsonb DEFAULT '{}'::jsonb NOT NULL
);


--
-- Name: journal_id_seq; Type: SEQUENCE; Schema: mu_admin; Owner: -
--

ALTER TABLE mu_admin.journal ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME mu_admin.journal_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: castle_siege; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.castle_siege (
    map_svr_group integer NOT NULL,
    hunt_open boolean DEFAULT false NOT NULL,
    lord_mixes integer DEFAULT 0 NOT NULL,
    lord_mix_date date,
    CONSTRAINT castle_siege_lord_mixes_check CHECK ((lord_mixes >= 0))
);


--
-- Name: character_effects; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.character_effects (
    character_name character varying(10) NOT NULL,
    effect smallint NOT NULL,
    until bigint NOT NULL,
    ends_at_death boolean NOT NULL
);


--
-- Name: chat_log; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.chat_log (
    id bigint NOT NULL,
    at timestamp with time zone NOT NULL,
    channel text NOT NULL,
    character_name character varying(10) NOT NULL,
    receiver character varying(10),
    map smallint NOT NULL,
    message text NOT NULL
);


--
-- Name: chat_log_id_seq; Type: SEQUENCE; Schema: mu_runtime; Owner: -
--

ALTER TABLE mu_runtime.chat_log ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME mu_runtime.chat_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: cheat_signs; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.cheat_signs (
    account_id character varying(10) NOT NULL,
    character_name character varying(10) NOT NULL,
    kind text NOT NULL,
    day date NOT NULL,
    count integer NOT NULL,
    first_at timestamp with time zone NOT NULL,
    last_at timestamp with time zone NOT NULL,
    detail text NOT NULL,
    address text NOT NULL,
    reviewed boolean DEFAULT false NOT NULL
);


--
-- Name: class_cards; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.class_cards (
    account_id character varying(10) NOT NULL,
    class smallint NOT NULL
);


--
-- Name: coin_events; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.coin_events (
    id bigint NOT NULL,
    at timestamp with time zone DEFAULT now() NOT NULL,
    kind text NOT NULL,
    account_id character varying(10) NOT NULL,
    character_name character varying(10),
    coin text NOT NULL,
    amount integer NOT NULL,
    balance integer NOT NULL,
    package integer,
    partner character varying(10)
);


--
-- Name: coin_events_id_seq; Type: SEQUENCE; Schema: mu_runtime; Owner: -
--

ALTER TABLE mu_runtime.coin_events ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME mu_runtime.coin_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: event_entries; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.event_entries (
    id bigint NOT NULL,
    server_code integer NOT NULL,
    round uuid NOT NULL,
    event text NOT NULL,
    account_id character varying(10) NOT NULL,
    character_name character varying(10) NOT NULL,
    credits integer NOT NULL,
    at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT event_entries_credits_check CHECK ((credits > 0))
);


--
-- Name: event_entries_id_seq; Type: SEQUENCE; Schema: mu_runtime; Owner: -
--

ALTER TABLE mu_runtime.event_entries ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME mu_runtime.event_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: event_states; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.event_states (
    server_code integer NOT NULL,
    event text NOT NULL,
    state jsonb NOT NULL
);


--
-- Name: golden_archer; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.golden_archer (
    account_id character varying(10) NOT NULL,
    renas integer NOT NULL,
    CONSTRAINT golden_archer_renas_check CHECK ((renas > 0))
);


--
-- Name: ground_items; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.ground_items (
    serial bigint NOT NULL,
    item bytea NOT NULL,
    dropped_by character varying(10),
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    expires_at timestamp with time zone NOT NULL,
    CONSTRAINT ground_items_item_check CHECK ((octet_length(item) = 16))
);


--
-- Name: item_checks; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.item_checks (
    id bigint NOT NULL,
    at timestamp with time zone DEFAULT now() NOT NULL,
    items bigint NOT NULL,
    copied integer NOT NULL,
    copies jsonb NOT NULL
);


--
-- Name: item_checks_id_seq; Type: SEQUENCE; Schema: mu_runtime; Owner: -
--

ALTER TABLE mu_runtime.item_checks ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME mu_runtime.item_checks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: item_events; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.item_events (
    id bigint NOT NULL,
    at timestamp with time zone DEFAULT now() NOT NULL,
    kind text NOT NULL,
    account_id character varying(10) NOT NULL,
    character_name character varying(10) NOT NULL,
    serial bigint,
    item bytea,
    zen bigint DEFAULT 0 NOT NULL,
    partner character varying(10)
);


--
-- Name: item_events_id_seq; Type: SEQUENCE; Schema: mu_runtime; Owner: -
--

ALTER TABLE mu_runtime.item_events ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME mu_runtime.item_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: migrations; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.migrations (
    name text NOT NULL,
    sha256 text NOT NULL,
    applied_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: mix_boxes; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.mix_boxes (
    character_name character varying(10) NOT NULL,
    items bytea NOT NULL,
    CONSTRAINT mix_boxes_items_check CHECK ((octet_length(items) = 512))
);


--
-- Name: npc_quests; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.npc_quests (
    character_name character varying(10) NOT NULL,
    quest_group smallint NOT NULL,
    quest integer NOT NULL,
    kills integer[] NOT NULL
);


--
-- Name: open_vaults; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.open_vaults (
    account_id character varying(10) NOT NULL,
    number integer NOT NULL
);


--
-- Name: post_bans; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.post_bans (
    character_name character varying(10) NOT NULL,
    banned_by character varying(10) NOT NULL,
    at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: session_leases; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.session_leases (
    account_id character varying(10) NOT NULL,
    server_code integer NOT NULL,
    token_hash bytea NOT NULL,
    expires_at timestamp with time zone NOT NULL,
    character_name character varying(10),
    revision bigint DEFAULT 0 NOT NULL
);


--
-- Name: talisman_places; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.talisman_places (
    character_name character varying(10) NOT NULL,
    map smallint NOT NULL,
    x smallint NOT NULL,
    y smallint NOT NULL
);


--
-- Name: web_coin_receipts; Type: TABLE; Schema: mu_runtime; Owner: -
--

CREATE TABLE mu_runtime.web_coin_receipts (
    operation_key text NOT NULL,
    at timestamp with time zone DEFAULT now() NOT NULL,
    account_id character varying(10) NOT NULL,
    coin text NOT NULL,
    amount integer NOT NULL,
    balance_before integer NOT NULL,
    balance_after integer NOT NULL,
    CONSTRAINT web_coin_receipts_amount_check CHECK ((amount > 0)),
    CONSTRAINT web_coin_receipts_operation_key_check CHECK (((length(operation_key) >= 1) AND (length(operation_key) <= 100)))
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
    "GameIDC" character varying(10),
    "MoveCnt" smallint DEFAULT 0,
    "ExtClass" integer DEFAULT 0 NOT NULL,
    "ExtWarehouse" integer DEFAULT 0 NOT NULL,
    "GameID6" character varying(10),
    "GameID7" character varying(10),
    "GameID8" character varying(10),
    "GameID9" character varying(10),
    "GameID10" character varying(10),
    CONSTRAINT "AccountCharacter_MoveCnt_check" CHECK ((("MoveCnt" >= 0) AND ("MoveCnt" <= 255)))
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
-- Name: CashLog; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CashLog" (
    "ID" integer NOT NULL,
    "UserID" character varying(16),
    "Amount" numeric(19,4),
    "SentDate" timestamp(0) without time zone DEFAULT LOCALTIMESTAMP(0)
);


--
-- Name: CashLog_ID_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."CashLog" ALTER COLUMN "ID" ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public."CashLog_ID_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: CashShopData; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CashShopData" (
    "AccountID" character varying(10) NOT NULL,
    "WCoinC" integer DEFAULT 0 NOT NULL,
    "WCoinP" integer DEFAULT 0 NOT NULL,
    "GoblinPoint" integer DEFAULT 0 NOT NULL
);


--
-- Name: CashShopInventory; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CashShopInventory" (
    "BaseItemCode" integer NOT NULL,
    "MainItemCode" integer,
    "AccountID" character varying(10),
    "InventoryType" integer,
    "PackageMainIndex" integer,
    "ProductBaseIndex" integer,
    "ProductMainIndex" integer,
    "CoinValue" double precision,
    "ProductType" integer,
    "GiftName" character varying(10),
    "GiftText" character varying(200)
);


--
-- Name: CashShopInventory_BaseItemCode_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."CashShopInventory" ALTER COLUMN "BaseItemCode" ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public."CashShopInventory_BaseItemCode_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: CashShopPeriodicItem; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CashShopPeriodicItem" (
    "ItemSerial" integer NOT NULL,
    "Time" integer
);


--
-- Name: Character; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."Character" (
    "AccountID" character varying(10) NOT NULL,
    "Name" character varying(10) NOT NULL,
    "cLevel" integer DEFAULT 1,
    "LevelUpPoint" integer DEFAULT 0,
    "Class" smallint,
    "Experience" bigint DEFAULT 0,
    "Strength" integer,
    "Dexterity" integer,
    "Vitality" integer,
    "Energy" integer,
    "Leadership" integer DEFAULT 0,
    "Inventory" bytea,
    "MagicList" bytea,
    "Money" integer DEFAULT 0,
    "Life" real,
    "MaxLife" real,
    "Mana" real,
    "MaxMana" real,
    "BP" real,
    "MaxBP" real,
    "Shield" real,
    "MaxShield" real,
    "MapNumber" smallint,
    "MapPosX" smallint,
    "MapPosY" smallint,
    "MapDir" smallint DEFAULT 0,
    "PkCount" integer DEFAULT 0,
    "PkLevel" integer DEFAULT 3,
    "PkTime" integer DEFAULT 0,
    "MDate" timestamp(0) without time zone,
    "LDate" timestamp(0) without time zone,
    "CtlCode" smallint DEFAULT 0,
    "DbVersion" smallint DEFAULT 0,
    "Quest" bytea DEFAULT '\x00000000'::bytea,
    "ChatLimitTime" smallint DEFAULT 0,
    "FruitPoint" integer DEFAULT 0,
    "EffectList" bytea,
    "FruitAddPoint" integer DEFAULT 0 NOT NULL,
    "FruitSubPoint" integer DEFAULT 0 NOT NULL,
    "ResetCount" integer DEFAULT 0 NOT NULL,
    "MasterResetCount" integer DEFAULT 0 NOT NULL,
    "ExtInventory" integer DEFAULT 0 NOT NULL,
    "Kills" integer DEFAULT 0 NOT NULL,
    "Deads" integer DEFAULT 0 NOT NULL,
    bloc_expire timestamp(0) without time zone,
    "ItemStart" smallint DEFAULT 0 NOT NULL,
    "ResetDay" integer DEFAULT 0 NOT NULL,
    "ResetWek" integer DEFAULT 0 NOT NULL,
    "ResetMon" integer DEFAULT 0 NOT NULL,
    "CustomFlag" integer DEFAULT 0 NOT NULL,
    "CustomSkin" integer DEFAULT 0 NOT NULL,
    "LevelUpType" smallint DEFAULT 0 NOT NULL,
    CONSTRAINT "Character_Class_check" CHECK ((("Class" >= 0) AND ("Class" <= 255))),
    CONSTRAINT "Character_CtlCode_check" CHECK ((("CtlCode" >= 0) AND ("CtlCode" <= 255))),
    CONSTRAINT "Character_DbVersion_check" CHECK ((("DbVersion" >= 0) AND ("DbVersion" <= 255))),
    CONSTRAINT "Character_EffectList_check" CHECK ((octet_length("EffectList") <= 416)),
    CONSTRAINT "Character_Inventory_check" CHECK ((octet_length("Inventory") <= 3776)),
    CONSTRAINT "Character_ItemStart_check" CHECK ((("ItemStart" >= 0) AND ("ItemStart" <= 255))),
    CONSTRAINT "Character_LevelUpType_check" CHECK ((("LevelUpType" >= 0) AND ("LevelUpType" <= 255))),
    CONSTRAINT "Character_MagicList_check" CHECK ((octet_length("MagicList") <= 180)),
    CONSTRAINT "Character_MapDir_check" CHECK ((("MapDir" >= 0) AND ("MapDir" <= 255))),
    CONSTRAINT "Character_Quest_check" CHECK ((octet_length("Quest") <= 50))
);


--
-- Name: CustomAttack; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomAttack" (
    "Name" character varying(10) NOT NULL,
    "Active" smallint DEFAULT 0 NOT NULL,
    "Skill" smallint,
    "Map" smallint,
    "PosX" smallint,
    "PosY" smallint,
    "AutoBuff" smallint,
    "OffPvP" smallint,
    "AutoReset" smallint,
    "AutoAddStr" integer,
    "AutoAddAgi" integer,
    "AutoAddVit" integer,
    "AutoAddEne" integer,
    "AutoAddCmd" integer
);


--
-- Name: CustomAttackOffline; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomAttackOffline" (
    "AccountID" character varying(10) NOT NULL,
    "Name" character varying(10) NOT NULL,
    "IP" character varying(15) NOT NULL,
    "ServerName" character varying(50)
);


--
-- Name: CustomCommandDelay; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomCommandDelay" (
    "Name" character varying(10) NOT NULL,
    "Command" smallint NOT NULL,
    "Delay" integer NOT NULL
);


--
-- Name: CustomFlag; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomFlag" (
    "Name" character varying(10) NOT NULL,
    "FlagNumber" smallint DEFAULT 0 NOT NULL,
    CONSTRAINT "CustomFlag_FlagNumber_check" CHECK ((("FlagNumber" >= 0) AND ("FlagNumber" <= 255)))
);


--
-- Name: CustomGift; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomGift" (
    "AccountID" character varying(10) NOT NULL,
    "Quantity" integer DEFAULT 0 NOT NULL
);


--
-- Name: CustomItemBank; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomItemBank" (
    "AccountID" character varying(10) NOT NULL,
    "ItemIndex" integer NOT NULL,
    "ItemLevel" smallint NOT NULL,
    "ItemCount" integer NOT NULL
);


--
-- Name: CustomJewelBank; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomJewelBank" (
    "AccountID" character varying(10) NOT NULL,
    "Bless" integer DEFAULT 0 NOT NULL,
    "Soul" integer DEFAULT 0 NOT NULL,
    "Life" integer DEFAULT 0 NOT NULL,
    "Creation" integer DEFAULT 0 NOT NULL,
    "Guardian" integer DEFAULT 0 NOT NULL,
    "GemStone" integer DEFAULT 0 NOT NULL,
    "Harmony" integer DEFAULT 0 NOT NULL,
    "Chaos" integer DEFAULT 0 NOT NULL,
    "LowStone" integer DEFAULT 0 NOT NULL,
    "HighStone" integer DEFAULT 0 NOT NULL
);


--
-- Name: CustomLuckyWheel; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomLuckyWheel" (
    "AccountID" character varying(10) NOT NULL,
    "WheelType" smallint NOT NULL,
    "Amount" integer NOT NULL,
    CONSTRAINT "CustomLuckyWheel_WheelType_check" CHECK ((("WheelType" >= 0) AND ("WheelType" <= 255)))
);


--
-- Name: CustomNpcQuest; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomNpcQuest" (
    "Name" character varying(10) NOT NULL,
    "Quest" integer DEFAULT 0 NOT NULL,
    "Count" integer DEFAULT 0 NOT NULL,
    "MonsterCount" integer DEFAULT 0 NOT NULL
);


--
-- Name: CustomQuest; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomQuest" (
    "Name" character varying(10) NOT NULL,
    "Quest" integer DEFAULT 0 NOT NULL,
    "MonsterCount" integer DEFAULT 0 NOT NULL
);


--
-- Name: CustomSkin; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomSkin" (
    "Name" character varying(10) NOT NULL,
    "SkinNumber" smallint NOT NULL,
    CONSTRAINT "CustomSkin_SkinNumber_check" CHECK ((("SkinNumber" >= 0) AND ("SkinNumber" <= 255)))
);


--
-- Name: CustomStore; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomStore" (
    "Name" character varying(10) NOT NULL,
    "Active" smallint DEFAULT 0 NOT NULL,
    "Type" smallint DEFAULT 0 NOT NULL,
    "StoreName" character varying(36),
    CONSTRAINT "CustomStore_Active_check" CHECK ((("Active" >= 0) AND ("Active" <= 255)))
);


--
-- Name: CustomStoreOffline; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."CustomStoreOffline" (
    "AccountID" character varying(10) NOT NULL,
    "Name" character varying(10) NOT NULL,
    "IP" character varying(15) NOT NULL,
    "ServerName" character varying(50)
);


--
-- Name: DefaultClassType; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."DefaultClassType" (
    "Class" smallint NOT NULL,
    "Level" smallint DEFAULT 0,
    "LevelUpPoint" smallint DEFAULT 0,
    "Strength" smallint,
    "Dexterity" smallint,
    "Vitality" smallint,
    "Energy" smallint,
    "Leadership" smallint DEFAULT 0,
    "Inventory" bytea,
    "MagicList" bytea,
    "Life" real,
    "MaxLife" real,
    "Mana" real,
    "MaxMana" real,
    "MapNumber" smallint,
    "MapPosX" smallint,
    "MapPosY" smallint,
    "Quest" bytea,
    "DbVersion" smallint,
    "EffectList" bytea,
    CONSTRAINT "DefaultClassType_Class_check" CHECK ((("Class" >= 0) AND ("Class" <= 255))),
    CONSTRAINT "DefaultClassType_DbVersion_check" CHECK ((("DbVersion" >= 0) AND ("DbVersion" <= 255))),
    CONSTRAINT "DefaultClassType_EffectList_check" CHECK ((octet_length("EffectList") <= 208)),
    CONSTRAINT "DefaultClassType_Inventory_check" CHECK ((octet_length("Inventory") <= 3776)),
    CONSTRAINT "DefaultClassType_MagicList_check" CHECK ((octet_length("MagicList") <= 180)),
    CONSTRAINT "DefaultClassType_Quest_check" CHECK ((octet_length("Quest") <= 50))
);


--
-- Name: EventAuction; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."EventAuction" (
    "AuctionIndex" integer NOT NULL,
    "CoinType" smallint DEFAULT 0 NOT NULL,
    "CurrentBid" integer DEFAULT 0 NOT NULL,
    "CurrentAccount" character varying(10) NOT NULL,
    "CurrentName" character varying(10) NOT NULL,
    "Ended" smallint DEFAULT 0 NOT NULL
);


--
-- Name: EventAuctionReward; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."EventAuctionReward" (
    "Index" integer NOT NULL,
    "Account" character varying(10) NOT NULL,
    "ItemIndex" smallint DEFAULT 0 NOT NULL,
    "ItemLevel" smallint DEFAULT 0 NOT NULL,
    "ItemDur" smallint DEFAULT 0 NOT NULL,
    "ItemSkill" smallint DEFAULT 0 NOT NULL,
    "ItemLuck" smallint DEFAULT 0 NOT NULL,
    "ItemOption" smallint DEFAULT 0 NOT NULL,
    "ItemExcOpt" smallint DEFAULT 0 NOT NULL,
    "ItemSetOpt" smallint DEFAULT 0 NOT NULL,
    "ItemJoH" smallint DEFAULT 0 NOT NULL,
    "ItemOex" smallint DEFAULT 0 NOT NULL,
    "ItemSocket1" smallint DEFAULT 0 NOT NULL,
    "ItemSocket2" smallint DEFAULT 0 NOT NULL,
    "ItemSocket3" smallint DEFAULT 0 NOT NULL,
    "ItemSocket4" smallint DEFAULT 0 NOT NULL,
    "ItemSocket5" smallint DEFAULT 0 NOT NULL,
    "Time" integer DEFAULT 0 NOT NULL
);


--
-- Name: EventAuctionReward_Index_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."EventAuctionReward" ALTER COLUMN "Index" ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public."EventAuctionReward_Index_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: EventEntryCount; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."EventEntryCount" (
    "Name" character varying(10) NOT NULL,
    "Type" integer NOT NULL,
    "EntryCount" integer DEFAULT 0 NOT NULL
);


--
-- Name: EventLeoTheHelper; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."EventLeoTheHelper" (
    "Name" character varying(10) NOT NULL,
    "Status" integer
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
-- Name: EventRankingHistory; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."EventRankingHistory" (
    "Id" integer NOT NULL,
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


--
-- Name: EventRankingHistory_Id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."EventRankingHistory" ALTER COLUMN "Id" ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public."EventRankingHistory_Id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: EventRankingWeek; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."EventRankingWeek" (
    "CharacterName" character varying(10) NOT NULL,
    "AccountID" character varying(10) NOT NULL,
    "Event" character varying(4) NOT NULL,
    "Level" smallint NOT NULL,
    "Points" integer DEFAULT 0 NOT NULL,
    "Wins" integer DEFAULT 0 NOT NULL,
    "Plays" integer DEFAULT 0 NOT NULL
);


--
-- Name: EventSantaClaus; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."EventSantaClaus" (
    "Name" character varying(10) NOT NULL,
    "Status" integer
);


--
-- Name: ExtWarehouse; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."ExtWarehouse" (
    "AccountID" character varying(10) NOT NULL,
    "Items" bytea,
    "Money" integer,
    "Number" integer,
    CONSTRAINT "ExtWarehouse_Items_check" CHECK ((octet_length("Items") <= 3840))
);


--
-- Name: GameServerInfo; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."GameServerInfo" (
    "Number" integer DEFAULT 0 NOT NULL,
    "ItemCount" integer NOT NULL,
    "ZenCount" integer DEFAULT 0,
    "AceItemCount" integer
);


--
-- Name: Gens_Duprian; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."Gens_Duprian" (
    "Rank" bigint,
    "Name" character varying(10) NOT NULL,
    "Family" integer,
    "Contribution" integer
);


--
-- Name: Gens_Rank; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."Gens_Rank" (
    "Name" character varying(10) NOT NULL,
    "Family" integer,
    "Contribution" integer
);


--
-- Name: Gens_Reward; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."Gens_Reward" (
    "Name" character varying(10) NOT NULL,
    "Rank" integer,
    "Status" integer
);


--
-- Name: Gens_Varnert; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."Gens_Varnert" (
    "Rank" bigint,
    "Name" character varying(10) NOT NULL,
    "Family" integer,
    "Contribution" integer
);


--
-- Name: GremoryCase; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."GremoryCase" (
    "AccountID" character varying(10) NOT NULL,
    "Name" character varying(10),
    "StorageType" integer NOT NULL,
    "RewardSource" integer NOT NULL,
    "AuthCode" integer DEFAULT 0 NOT NULL,
    "ItemGUID" integer DEFAULT 0 NOT NULL,
    "ItemIndex" smallint DEFAULT 0 NOT NULL,
    "ItemLevel" smallint DEFAULT 0 NOT NULL,
    "ItemDurability" smallint DEFAULT 0 NOT NULL,
    "ItemSkill" smallint DEFAULT 0 NOT NULL,
    "ItemLuck" smallint DEFAULT 0 NOT NULL,
    "ItemOption" smallint DEFAULT 0 NOT NULL,
    "ItemExcOpt" smallint DEFAULT 0 NOT NULL,
    "ItemSetOpt" smallint DEFAULT 0 NOT NULL,
    "ItemJoH" smallint DEFAULT 0 NOT NULL,
    "ItemOex" smallint DEFAULT 0 NOT NULL,
    "ItemSocket1" smallint DEFAULT 0 NOT NULL,
    "ItemSocket2" smallint DEFAULT 0 NOT NULL,
    "ItemSocket3" smallint DEFAULT 0 NOT NULL,
    "ItemSocket4" smallint DEFAULT 0 NOT NULL,
    "ItemSocket5" smallint DEFAULT 0 NOT NULL,
    "ItemDuration" integer DEFAULT 0 NOT NULL,
    "ReceiveDate" bigint NOT NULL,
    "ExpireDate" bigint NOT NULL
);


--
-- Name: Guild; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."Guild" (
    "G_Name" character varying(8) NOT NULL,
    "G_Mark" bytea,
    "G_Score" integer DEFAULT 0,
    "G_Master" character varying(10),
    "G_Count" integer,
    "G_Notice" character varying(60),
    "Number" integer NOT NULL,
    "G_Type" integer DEFAULT 0 NOT NULL,
    "G_Rival" integer DEFAULT 0 NOT NULL,
    "G_Union" integer DEFAULT 0 NOT NULL,
    "MemberCount" integer DEFAULT 0,
    CONSTRAINT "Guild_G_Mark_check" CHECK ((octet_length("G_Mark") <= 32))
);


--
-- Name: GuildMember; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."GuildMember" (
    "Name" character varying(10) NOT NULL,
    "G_Name" character varying(8) NOT NULL,
    "G_Level" smallint,
    "G_Status" smallint DEFAULT 0 NOT NULL,
    CONSTRAINT "GuildMember_G_Level_check" CHECK ((("G_Level" >= 0) AND ("G_Level" <= 255))),
    CONSTRAINT "GuildMember_G_Status_check" CHECK ((("G_Status" >= 0) AND ("G_Status" <= 255)))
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
-- Name: HelperData; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."HelperData" (
    "Name" character varying(10) NOT NULL,
    "Data" bytea,
    CONSTRAINT "HelperData_Data_check" CHECK ((octet_length("Data") = 256))
);


--
-- Name: ItemLog; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."ItemLog" (
    "SEQ" integer NOT NULL,
    "Acc" character varying(10),
    "Name" character varying(10),
    "ItemCode" bytea,
    "SN" integer,
    "iName" character varying(50),
    "iLvl" character varying(50),
    "iSkill" smallint,
    "iLuck" smallint,
    "iExt" character varying(500),
    "iSet" smallint,
    i380 smallint,
    "iJh" smallint,
    "SentDate" timestamp(0) without time zone DEFAULT LOCALTIMESTAMP(0),
    CONSTRAINT "ItemLog_ItemCode_check" CHECK ((octet_length("ItemCode") <= 32))
);


--
-- Name: ItemLog_SEQ_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."ItemLog" ALTER COLUMN "SEQ" ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public."ItemLog_SEQ_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: LOG_CREDITOS; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."LOG_CREDITOS" (
    id_creditos integer NOT NULL,
    login character varying(10),
    valor integer DEFAULT 0 NOT NULL,
    data timestamp(0) without time zone DEFAULT LOCALTIMESTAMP(0) NOT NULL,
    ip character(15),
    tipo smallint DEFAULT 0 NOT NULL
);


--
-- Name: LOG_CREDITOS_id_creditos_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."LOG_CREDITOS" ALTER COLUMN id_creditos ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public."LOG_CREDITOS_id_creditos_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: LuckyCoin; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."LuckyCoin" (
    "AccountID" character varying(10) NOT NULL,
    "LuckyCoin" integer
);


--
-- Name: LuckyItem; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."LuckyItem" (
    "ItemSerial" integer NOT NULL,
    "DurabilitySmall" integer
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
    sno__numb character(18) NOT NULL,
    post_code character(6),
    addr_info character varying(50),
    addr_deta character varying(50),
    tel__numb character varying(20),
    phon_numb character varying(15),
    mail_addr character varying(50),
    fpas_ques character varying(50),
    fpas_answ character varying(50),
    job__code character(2),
    appl_days timestamp(3) without time zone,
    modi_days timestamp(3) without time zone,
    out__days timestamp(3) without time zone,
    true_days timestamp(3) without time zone,
    mail_chek character(1) DEFAULT '0'::bpchar,
    bloc_code character(1) NOT NULL,
    ctl1_code character(1) NOT NULL,
    "AccountLevel" integer DEFAULT 0 NOT NULL,
    "AccountExpireDate" timestamp(0) without time zone DEFAULT '1900-01-01 00:00:00'::timestamp without time zone NOT NULL,
    "Lock" integer DEFAULT 0 NOT NULL,
    bloc_expire timestamp(0) without time zone,
    "ShowBanner" smallint DEFAULT 0 NOT NULL,
    "OnlineRewardTime1" smallint DEFAULT 0 NOT NULL,
    "OnlineRewardTime2" smallint DEFAULT 0 NOT NULL,
    "OnlineRewardTime3" smallint DEFAULT 0 NOT NULL,
    "WarehouseCount" smallint DEFAULT 0 NOT NULL,
    CONSTRAINT "MEMB_INFO_WarehouseCount_check" CHECK ((("WarehouseCount" >= 0) AND ("WarehouseCount" <= 255)))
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
    "ServerName" character varying(50),
    "IP" character varying(15),
    "ConnectTM" timestamp(0) without time zone,
    "DisConnectTM" timestamp(0) without time zone,
    "OnlineHours" integer DEFAULT 0,
    CONSTRAINT "MEMB_STAT_ConnectStat_check" CHECK ((("ConnectStat" >= 0) AND ("ConnectStat" <= 255)))
);


--
-- Name: MK_Server; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."MK_Server" (
    rei_do_mk smallint DEFAULT 0 NOT NULL,
    recorde_on integer NOT NULL
);


--
-- Name: Marry; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."Marry" (
    "Character" character varying(15) NOT NULL,
    "MarryCharacter" character varying(15) NOT NULL,
    "MarriedOn" timestamp(3) without time zone DEFAULT LOCALTIMESTAMP(0) NOT NULL
);


--
-- Name: MasterSkillTree; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."MasterSkillTree" (
    "Name" character varying(50) NOT NULL,
    "MasterLevel" integer,
    "MasterPoint" integer,
    "MasterExperience" bigint,
    "MasterSkill" bytea,
    CONSTRAINT "MasterSkillTree_MasterSkill_check" CHECK ((octet_length("MasterSkill") <= 180))
);


--
-- Name: MuCastle_DATA; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."MuCastle_DATA" (
    "MAP_SVR_GROUP" integer NOT NULL,
    "SIEGE_START_DATE" timestamp(3) without time zone NOT NULL,
    "SIEGE_END_DATE" timestamp(3) without time zone NOT NULL,
    "SIEGE_GUILDLIST_SETTED" smallint NOT NULL,
    "SIEGE_ENDED" smallint DEFAULT 0 NOT NULL,
    "CASTLE_OCCUPY" smallint DEFAULT 0 NOT NULL,
    "OWNER_GUILD" character varying(8) NOT NULL,
    "MONEY" numeric(19,4) DEFAULT 0 NOT NULL,
    "TAX_RATE_CHAOS" integer DEFAULT 0 NOT NULL,
    "TAX_RATE_STORE" integer DEFAULT 0 NOT NULL,
    "TAX_HUNT_ZONE" integer DEFAULT 0 NOT NULL,
    CONSTRAINT "MuCastle_DATA_CASTLE_OCCUPY_check" CHECK (("CASTLE_OCCUPY" = ANY (ARRAY[0, 1]))),
    CONSTRAINT "MuCastle_DATA_SIEGE_ENDED_check" CHECK (("SIEGE_ENDED" = ANY (ARRAY[0, 1]))),
    CONSTRAINT "MuCastle_DATA_SIEGE_GUILDLIST_SETTED_check" CHECK (("SIEGE_GUILDLIST_SETTED" = ANY (ARRAY[0, 1])))
);


--
-- Name: MuCastle_MONEY_STATISTICS; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."MuCastle_MONEY_STATISTICS" (
    "MAP_SVR_GROUP" integer NOT NULL,
    "LOG_DATE" timestamp(3) without time zone NOT NULL,
    "MONEY_CHANGE" numeric(19,4) NOT NULL
);


--
-- Name: MuCastle_NPC; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."MuCastle_NPC" (
    "MAP_SVR_GROUP" integer NOT NULL,
    "NPC_NUMBER" integer NOT NULL,
    "NPC_INDEX" integer NOT NULL,
    "NPC_DF_LEVEL" integer NOT NULL,
    "NPC_RG_LEVEL" integer NOT NULL,
    "NPC_MAXHP" integer NOT NULL,
    "NPC_HP" integer NOT NULL,
    "NPC_X" smallint NOT NULL,
    "NPC_Y" smallint NOT NULL,
    "NPC_DIR" smallint NOT NULL,
    "NPC_CREATEDATE" timestamp(3) without time zone NOT NULL,
    CONSTRAINT "MuCastle_NPC_NPC_DIR_check" CHECK ((("NPC_DIR" >= 0) AND ("NPC_DIR" <= 255))),
    CONSTRAINT "MuCastle_NPC_NPC_X_check" CHECK ((("NPC_X" >= 0) AND ("NPC_X" <= 255))),
    CONSTRAINT "MuCastle_NPC_NPC_Y_check" CHECK ((("NPC_Y" >= 0) AND ("NPC_Y" <= 255)))
);


--
-- Name: MuCastle_REG_SIEGE; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."MuCastle_REG_SIEGE" (
    "MAP_SVR_GROUP" integer NOT NULL,
    "REG_SIEGE_GUILD" character varying(8) NOT NULL,
    "REG_MARKS" integer NOT NULL,
    "IS_GIVEUP" smallint NOT NULL,
    "SEQ_NUM" integer NOT NULL,
    CONSTRAINT "MuCastle_REG_SIEGE_IS_GIVEUP_check" CHECK ((("IS_GIVEUP" >= 0) AND ("IS_GIVEUP" <= 255)))
);


--
-- Name: MuCastle_SIEGE_GUILDLIST; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."MuCastle_SIEGE_GUILDLIST" (
    "MAP_SVR_GROUP" integer NOT NULL,
    "GUILD_NAME" character varying(8) NOT NULL,
    "GUILD_ID" integer NOT NULL,
    "GUILD_INVOLVED" smallint NOT NULL,
    "GUILD_SCORE" integer NOT NULL,
    CONSTRAINT "MuCastle_SIEGE_GUILDLIST_GUILD_INVOLVED_check" CHECK (("GUILD_INVOLVED" = ANY (ARRAY[0, 1])))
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
    "Rkey" smallint,
    "QWERLevel" integer,
    CONSTRAINT "OptionData_ChatWindow_check" CHECK ((("ChatWindow" >= 0) AND ("ChatWindow" <= 255))),
    CONSTRAINT "OptionData_Ekey_check" CHECK ((("Ekey" >= 0) AND ("Ekey" <= 255))),
    CONSTRAINT "OptionData_GameOption_check" CHECK ((("GameOption" >= 0) AND ("GameOption" <= 255))),
    CONSTRAINT "OptionData_Qkey_check" CHECK ((("Qkey" >= 0) AND ("Qkey" <= 255))),
    CONSTRAINT "OptionData_Rkey_check" CHECK ((("Rkey" >= 0) AND ("Rkey" <= 255))),
    CONSTRAINT "OptionData_SkillKey_check" CHECK ((octet_length("SkillKey") = 20)),
    CONSTRAINT "OptionData_Wkey_check" CHECK ((("Wkey" >= 0) AND ("Wkey" <= 255)))
);


--
-- Name: PShopItemValue; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."PShopItemValue" (
    "Name" character varying(10) NOT NULL,
    "Slot" integer DEFAULT 0 NOT NULL,
    "Serial" integer DEFAULT 0 NOT NULL,
    "Value" integer DEFAULT 0 NOT NULL
);


--
-- Name: QuestKillCount; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."QuestKillCount" (
    "Name" character varying(10) NOT NULL,
    "QuestIndex" integer,
    "MonsterClass1" integer,
    "KillCount1" integer,
    "MonsterClass2" integer,
    "KillCount2" integer,
    "MonsterClass3" integer,
    "KillCount3" integer,
    "MonsterClass4" integer,
    "KillCount4" integer,
    "MonsterClass5" integer,
    "KillCount5" integer
);


--
-- Name: QuestWorld; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."QuestWorld" (
    "Name" character varying(10) NOT NULL,
    "QuestWorldList" bytea,
    CONSTRAINT "QuestWorld_QuestWorldList_check" CHECK ((octet_length("QuestWorldList") <= 400))
);


--
-- Name: RankingBattleRoyale; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingBattleRoyale" (
    "Name" character varying(10) NOT NULL,
    "Score" integer DEFAULT 0 NOT NULL
);


--
-- Name: RankingBloodCastle; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingBloodCastle" (
    "Name" character varying(10) NOT NULL,
    "Score" integer,
    "Score_semanal" integer DEFAULT 0 NOT NULL
);


--
-- Name: RankingCastleSiegeKills; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingCastleSiegeKills" (
    "Name" character varying(10) NOT NULL,
    "GName" character varying(8) NOT NULL,
    "Kills" integer DEFAULT 0 NOT NULL,
    "Deaths" integer DEFAULT 0 NOT NULL
);


--
-- Name: RankingCastleSiegeTime; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingCastleSiegeTime" (
    "Name" character varying(10) NOT NULL,
    "GName" character varying(8) NOT NULL,
    "SwitchTime" integer DEFAULT 0 NOT NULL,
    "CrownTime" integer DEFAULT 0 NOT NULL
);


--
-- Name: RankingChaosCastle; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingChaosCastle" (
    "Name" character varying(10) NOT NULL,
    "Score" integer,
    "Score_semanal" integer DEFAULT 0 NOT NULL
);


--
-- Name: RankingDevilSquare; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingDevilSquare" (
    "Name" character varying(10) NOT NULL,
    "Score" integer,
    "Score_semanal" integer DEFAULT 0 NOT NULL
);


--
-- Name: RankingDuel; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingDuel" (
    "Name" character varying(10) NOT NULL,
    "WinScore" integer,
    "LoseScore" integer,
    "WinScore_semanal" integer DEFAULT 0 NOT NULL
);


--
-- Name: RankingGvG; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingGvG" (
    "Guild" character varying(8) NOT NULL,
    "Score" integer DEFAULT 0 NOT NULL
);


--
-- Name: RankingIllusionTemple; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingIllusionTemple" (
    "Name" character varying(10) NOT NULL,
    "Score" integer
);


--
-- Name: RankingKingGuild; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingKingGuild" (
    "Name" character varying(8) NOT NULL,
    "Score" integer,
    "Score_semanal" integer
);


--
-- Name: RankingKingPlayer; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingKingPlayer" (
    "Name" character varying(10) NOT NULL,
    "Score" integer,
    "Score_semanal" integer
);


--
-- Name: RankingPvpChampionship; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingPvpChampionship" (
    "Name" character varying(10) NOT NULL,
    "Wins" integer DEFAULT 0 NOT NULL,
    "Kills" integer DEFAULT 0 NOT NULL,
    "Deaths" integer DEFAULT 0 NOT NULL
);


--
-- Name: RankingTvT; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."RankingTvT" (
    "Name" character varying(10) NOT NULL,
    "Kills" integer DEFAULT 0 NOT NULL,
    "Deads" integer DEFAULT 0 NOT NULL
);


--
-- Name: ServerFirst; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."ServerFirst" (
    "Goal" character varying(32) NOT NULL,
    "Title" character varying(64) NOT NULL,
    "CharacterName" character varying(10) NOT NULL,
    "AccountID" character varying(10) NOT NULL,
    "Credits" integer NOT NULL,
    "AchievedAt" timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: T_CGuid; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."T_CGuid" (
    "GUID" integer NOT NULL,
    "Name" character varying(10) NOT NULL
);


--
-- Name: T_CGuid_GUID_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."T_CGuid" ALTER COLUMN "GUID" ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public."T_CGuid_GUID_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: T_FriendList; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."T_FriendList" (
    "GUID" integer NOT NULL,
    "FriendGuid" integer,
    "FriendName" character varying(10),
    "Del" smallint DEFAULT 0,
    CONSTRAINT "T_FriendList_Del_check" CHECK ((("Del" >= 0) AND ("Del" <= 255)))
);


--
-- Name: T_FriendMail; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."T_FriendMail" (
    "MemoIndex" integer DEFAULT 10 NOT NULL,
    "GUID" integer NOT NULL,
    "FriendName" character varying(10),
    "wDate" timestamp(0) without time zone DEFAULT LOCALTIMESTAMP(0) NOT NULL,
    "Subject" character varying(50),
    "bRead" smallint DEFAULT 0 NOT NULL,
    "Memo" bytea,
    "Photo" bytea,
    "Dir" smallint DEFAULT 0,
    "Act" smallint DEFAULT 0,
    CONSTRAINT "T_FriendMail_Act_check" CHECK ((("Act" >= 0) AND ("Act" <= 255))),
    CONSTRAINT "T_FriendMail_Dir_check" CHECK ((("Dir" >= 0) AND ("Dir" <= 255))),
    CONSTRAINT "T_FriendMail_Memo_check" CHECK ((octet_length("Memo") <= 1000)),
    CONSTRAINT "T_FriendMail_Photo_check" CHECK ((octet_length("Photo") = ANY (ARRAY[18, 27]))),
    CONSTRAINT "T_FriendMail_bRead_check" CHECK (("bRead" = ANY (ARRAY[0, 1])))
);


--
-- Name: T_FriendMain; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."T_FriendMain" (
    "GUID" integer NOT NULL,
    "Name" character varying(10) NOT NULL,
    "FriendCount" smallint,
    "MemoCount" integer DEFAULT 10,
    "MemoTotal" integer DEFAULT 0,
    CONSTRAINT "T_FriendMain_FriendCount_check" CHECK ((("FriendCount" >= 0) AND ("FriendCount" <= 255)))
);


--
-- Name: T_PetItem_Info; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."T_PetItem_Info" (
    "ItemSerial" integer NOT NULL,
    "Pet_Level" smallint DEFAULT 0,
    "Pet_Exp" integer DEFAULT 0
);


--
-- Name: T_WaitFriend; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."T_WaitFriend" (
    "GUID" integer NOT NULL,
    "FriendGuid" integer NOT NULL,
    "FriendName" character varying(10) NOT NULL
);


--
-- Name: WZ_CW_INFO; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."WZ_CW_INFO" (
    "MAP_SVR_GROUP" integer,
    "CRYWOLF_OCCUFY" integer,
    "CRYWOLF_STATE" integer
);


--
-- Name: Warehouse; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."Warehouse" (
    "AccountID" character varying(10) NOT NULL,
    "Items" bytea,
    "Money" integer DEFAULT 0,
    "EndUseDate" timestamp(0) without time zone,
    "DbVersion" smallint DEFAULT 0,
    pw smallint DEFAULT 0,
    CONSTRAINT "Warehouse_DbVersion_check" CHECK ((("DbVersion" >= 0) AND ("DbVersion" <= 255))),
    CONSTRAINT "Warehouse_Items_check" CHECK ((octet_length("Items") <= 3840))
);


--
-- Name: WarehouseGuild; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."WarehouseGuild" (
    "Guild" character varying(10) NOT NULL,
    "Items" bytea,
    "Money" integer DEFAULT 0,
    "EndUseDate" timestamp(0) without time zone,
    "DbVersion" smallint DEFAULT 0,
    pw smallint DEFAULT 0,
    CONSTRAINT "WarehouseGuild_DbVersion_check" CHECK ((("DbVersion" >= 0) AND ("DbVersion" <= 255))),
    CONSTRAINT "WarehouseGuild_Items_check" CHECK ((octet_length("Items") <= 3840))
);


--
-- Name: WeeklyContest; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."WeeklyContest" (
    "Event" character varying(4) NOT NULL,
    "StartedAt" timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: WeeklyContestWinner; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."WeeklyContestWinner" (
    "Id" integer NOT NULL,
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


--
-- Name: WeeklyContestWinner_Id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public."WeeklyContestWinner" ALTER COLUMN "Id" ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public."WeeklyContestWinner_Id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: account_notes account_notes_pkey; Type: CONSTRAINT; Schema: mu_admin; Owner: -
--

ALTER TABLE ONLY mu_admin.account_notes
    ADD CONSTRAINT account_notes_pkey PRIMARY KEY (account_id);


--
-- Name: journal journal_pkey; Type: CONSTRAINT; Schema: mu_admin; Owner: -
--

ALTER TABLE ONLY mu_admin.journal
    ADD CONSTRAINT journal_pkey PRIMARY KEY (id);


--
-- Name: castle_siege castle_siege_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.castle_siege
    ADD CONSTRAINT castle_siege_pkey PRIMARY KEY (map_svr_group);


--
-- Name: character_effects character_effects_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.character_effects
    ADD CONSTRAINT character_effects_pkey PRIMARY KEY (character_name, effect);


--
-- Name: chat_log chat_log_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.chat_log
    ADD CONSTRAINT chat_log_pkey PRIMARY KEY (id);


--
-- Name: cheat_signs cheat_signs_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.cheat_signs
    ADD CONSTRAINT cheat_signs_pkey PRIMARY KEY (account_id, character_name, kind, day);


--
-- Name: class_cards class_cards_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.class_cards
    ADD CONSTRAINT class_cards_pkey PRIMARY KEY (account_id, class);


--
-- Name: coin_events coin_events_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.coin_events
    ADD CONSTRAINT coin_events_pkey PRIMARY KEY (id);


--
-- Name: event_entries event_entries_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.event_entries
    ADD CONSTRAINT event_entries_pkey PRIMARY KEY (id);


--
-- Name: event_states event_states_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.event_states
    ADD CONSTRAINT event_states_pkey PRIMARY KEY (server_code, event);


--
-- Name: golden_archer golden_archer_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.golden_archer
    ADD CONSTRAINT golden_archer_pkey PRIMARY KEY (account_id);


--
-- Name: ground_items ground_items_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.ground_items
    ADD CONSTRAINT ground_items_pkey PRIMARY KEY (serial);


--
-- Name: item_checks item_checks_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.item_checks
    ADD CONSTRAINT item_checks_pkey PRIMARY KEY (id);


--
-- Name: item_events item_events_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.item_events
    ADD CONSTRAINT item_events_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (name);


--
-- Name: mix_boxes mix_boxes_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.mix_boxes
    ADD CONSTRAINT mix_boxes_pkey PRIMARY KEY (character_name);


--
-- Name: npc_quests npc_quests_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.npc_quests
    ADD CONSTRAINT npc_quests_pkey PRIMARY KEY (character_name, quest_group);


--
-- Name: open_vaults open_vaults_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.open_vaults
    ADD CONSTRAINT open_vaults_pkey PRIMARY KEY (account_id);


--
-- Name: post_bans post_bans_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.post_bans
    ADD CONSTRAINT post_bans_pkey PRIMARY KEY (character_name);


--
-- Name: session_leases session_leases_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.session_leases
    ADD CONSTRAINT session_leases_pkey PRIMARY KEY (account_id);


--
-- Name: talisman_places talisman_places_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.talisman_places
    ADD CONSTRAINT talisman_places_pkey PRIMARY KEY (character_name);


--
-- Name: web_coin_receipts web_coin_receipts_pkey; Type: CONSTRAINT; Schema: mu_runtime; Owner: -
--

ALTER TABLE ONLY mu_runtime.web_coin_receipts
    ADD CONSTRAINT web_coin_receipts_pkey PRIMARY KEY (operation_key);


--
-- Name: AccountCharacter AccountCharacter_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."AccountCharacter"
    ADD CONSTRAINT "AccountCharacter_pkey" PRIMARY KEY ("Id");


--
-- Name: CashShopData CashShopData_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CashShopData"
    ADD CONSTRAINT "CashShopData_pkey" PRIMARY KEY ("AccountID");


--
-- Name: CashShopInventory CashShopInventory_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CashShopInventory"
    ADD CONSTRAINT "CashShopInventory_pkey" PRIMARY KEY ("BaseItemCode");


--
-- Name: CashShopPeriodicItem CashShopPeriodicItem_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CashShopPeriodicItem"
    ADD CONSTRAINT "CashShopPeriodicItem_pkey" PRIMARY KEY ("ItemSerial");


--
-- Name: Character Character_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."Character"
    ADD CONSTRAINT "Character_pkey" PRIMARY KEY ("Name");


--
-- Name: CustomAttackOffline CustomAttackOffline_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomAttackOffline"
    ADD CONSTRAINT "CustomAttackOffline_pkey" PRIMARY KEY ("AccountID");


--
-- Name: CustomAttack CustomAttack_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomAttack"
    ADD CONSTRAINT "CustomAttack_pkey" PRIMARY KEY ("Name");


--
-- Name: CustomCommandDelay CustomCommandDelay_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomCommandDelay"
    ADD CONSTRAINT "CustomCommandDelay_pkey" PRIMARY KEY ("Name", "Command");


--
-- Name: CustomGift CustomGift_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomGift"
    ADD CONSTRAINT "CustomGift_pkey" PRIMARY KEY ("AccountID");


--
-- Name: CustomItemBank CustomItemBank_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomItemBank"
    ADD CONSTRAINT "CustomItemBank_pkey" PRIMARY KEY ("AccountID", "ItemIndex", "ItemLevel");


--
-- Name: CustomJewelBank CustomJewelBank_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomJewelBank"
    ADD CONSTRAINT "CustomJewelBank_pkey" PRIMARY KEY ("AccountID");


--
-- Name: CustomLuckyWheel CustomLuckyWheel_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomLuckyWheel"
    ADD CONSTRAINT "CustomLuckyWheel_pkey" PRIMARY KEY ("AccountID", "WheelType");


--
-- Name: CustomNpcQuest CustomNpcQuest_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomNpcQuest"
    ADD CONSTRAINT "CustomNpcQuest_pkey" PRIMARY KEY ("Name", "Quest");


--
-- Name: CustomQuest CustomQuest_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomQuest"
    ADD CONSTRAINT "CustomQuest_pkey" PRIMARY KEY ("Name");


--
-- Name: CustomSkin CustomSkin_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomSkin"
    ADD CONSTRAINT "CustomSkin_pkey" PRIMARY KEY ("Name", "SkinNumber");


--
-- Name: CustomStoreOffline CustomStoreOffline_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomStoreOffline"
    ADD CONSTRAINT "CustomStoreOffline_pkey" PRIMARY KEY ("AccountID");


--
-- Name: CustomStore CustomStore_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomStore"
    ADD CONSTRAINT "CustomStore_pkey" PRIMARY KEY ("Name");


--
-- Name: DefaultClassType DefaultClassType_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."DefaultClassType"
    ADD CONSTRAINT "DefaultClassType_pkey" PRIMARY KEY ("Class");


--
-- Name: EventAuction EventAuction_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."EventAuction"
    ADD CONSTRAINT "EventAuction_pkey" PRIMARY KEY ("AuctionIndex");


--
-- Name: EventEntryCount EventEntryCount_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."EventEntryCount"
    ADD CONSTRAINT "EventEntryCount_pkey" PRIMARY KEY ("Name", "Type");


--
-- Name: EventLeoTheHelper EventLeoTheHelper_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."EventLeoTheHelper"
    ADD CONSTRAINT "EventLeoTheHelper_pkey" PRIMARY KEY ("Name");


--
-- Name: EventRankingHistory EventRankingHistory_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."EventRankingHistory"
    ADD CONSTRAINT "EventRankingHistory_pkey" PRIMARY KEY ("Id");


--
-- Name: EventRankingWeek EventRankingWeek_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."EventRankingWeek"
    ADD CONSTRAINT "EventRankingWeek_pkey" PRIMARY KEY ("CharacterName", "Event", "Level");


--
-- Name: EventRanking EventRanking_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."EventRanking"
    ADD CONSTRAINT "EventRanking_pkey" PRIMARY KEY ("CharacterName", "Event", "Level");


--
-- Name: EventSantaClaus EventSantaClaus_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."EventSantaClaus"
    ADD CONSTRAINT "EventSantaClaus_pkey" PRIMARY KEY ("Name");


--
-- Name: GameServerInfo GameServerInfo_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."GameServerInfo"
    ADD CONSTRAINT "GameServerInfo_pkey" PRIMARY KEY ("Number");


--
-- Name: Gens_Rank Gens_Rank_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."Gens_Rank"
    ADD CONSTRAINT "Gens_Rank_pkey" PRIMARY KEY ("Name");


--
-- Name: Gens_Reward Gens_Reward_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."Gens_Reward"
    ADD CONSTRAINT "Gens_Reward_pkey" PRIMARY KEY ("Name");


--
-- Name: GuildMember GuildMember_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."GuildMember"
    ADD CONSTRAINT "GuildMember_pkey" PRIMARY KEY ("Name");


--
-- Name: Guild Guild_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."Guild"
    ADD CONSTRAINT "Guild_pkey" PRIMARY KEY ("G_Name");


--
-- Name: HelperData HelperData_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."HelperData"
    ADD CONSTRAINT "HelperData_pkey" PRIMARY KEY ("Name");


--
-- Name: LOG_CREDITOS LOG_CREDITOS_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."LOG_CREDITOS"
    ADD CONSTRAINT "LOG_CREDITOS_pkey" PRIMARY KEY (id_creditos);


--
-- Name: LuckyCoin LuckyCoin_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."LuckyCoin"
    ADD CONSTRAINT "LuckyCoin_pkey" PRIMARY KEY ("AccountID");


--
-- Name: LuckyItem LuckyItem_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."LuckyItem"
    ADD CONSTRAINT "LuckyItem_pkey" PRIMARY KEY ("ItemSerial");


--
-- Name: MEMB_INFO MEMB_INFO_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."MEMB_INFO"
    ADD CONSTRAINT "MEMB_INFO_pkey" PRIMARY KEY (memb___id);


--
-- Name: MEMB_STAT MEMB_STAT_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."MEMB_STAT"
    ADD CONSTRAINT "MEMB_STAT_pkey" PRIMARY KEY (memb___id);


--
-- Name: MasterSkillTree MasterSkillTree_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."MasterSkillTree"
    ADD CONSTRAINT "MasterSkillTree_pkey" PRIMARY KEY ("Name");


--
-- Name: MuCastle_DATA MuCastle_DATA_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."MuCastle_DATA"
    ADD CONSTRAINT "MuCastle_DATA_pkey" PRIMARY KEY ("MAP_SVR_GROUP");


--
-- Name: MuCastle_NPC MuCastle_NPC_MAP_SVR_GROUP_NPC_NUMBER_NPC_INDEX_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."MuCastle_NPC"
    ADD CONSTRAINT "MuCastle_NPC_MAP_SVR_GROUP_NPC_NUMBER_NPC_INDEX_key" UNIQUE ("MAP_SVR_GROUP", "NPC_NUMBER", "NPC_INDEX");


--
-- Name: MuCastle_REG_SIEGE MuCastle_REG_SIEGE_MAP_SVR_GROUP_REG_SIEGE_GUILD_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."MuCastle_REG_SIEGE"
    ADD CONSTRAINT "MuCastle_REG_SIEGE_MAP_SVR_GROUP_REG_SIEGE_GUILD_key" UNIQUE ("MAP_SVR_GROUP", "REG_SIEGE_GUILD");


--
-- Name: OptionData OptionData_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."OptionData"
    ADD CONSTRAINT "OptionData_pkey" PRIMARY KEY ("Name");


--
-- Name: MEMB_CREDITS PK_MEMB_CREDITS; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."MEMB_CREDITS"
    ADD CONSTRAINT "PK_MEMB_CREDITS" PRIMARY KEY (memb___id);


--
-- Name: PShopItemValue PShopItemValue_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PShopItemValue"
    ADD CONSTRAINT "PShopItemValue_pkey" PRIMARY KEY ("Name", "Slot");


--
-- Name: QuestKillCount QuestKillCount_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."QuestKillCount"
    ADD CONSTRAINT "QuestKillCount_pkey" PRIMARY KEY ("Name");


--
-- Name: QuestWorld QuestWorld_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."QuestWorld"
    ADD CONSTRAINT "QuestWorld_pkey" PRIMARY KEY ("Name");


--
-- Name: RankingBattleRoyale RankingBattleRoyale_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingBattleRoyale"
    ADD CONSTRAINT "RankingBattleRoyale_pkey" PRIMARY KEY ("Name");


--
-- Name: RankingBloodCastle RankingBloodCastle_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingBloodCastle"
    ADD CONSTRAINT "RankingBloodCastle_pkey" PRIMARY KEY ("Name");


--
-- Name: RankingCastleSiegeKills RankingCastleSiegeKills_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingCastleSiegeKills"
    ADD CONSTRAINT "RankingCastleSiegeKills_pkey" PRIMARY KEY ("Name");


--
-- Name: RankingCastleSiegeTime RankingCastleSiegeTime_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingCastleSiegeTime"
    ADD CONSTRAINT "RankingCastleSiegeTime_pkey" PRIMARY KEY ("Name");


--
-- Name: RankingChaosCastle RankingChaosCastle_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingChaosCastle"
    ADD CONSTRAINT "RankingChaosCastle_pkey" PRIMARY KEY ("Name");


--
-- Name: RankingDevilSquare RankingDevilSquare_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingDevilSquare"
    ADD CONSTRAINT "RankingDevilSquare_pkey" PRIMARY KEY ("Name");


--
-- Name: RankingDuel RankingDuel_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingDuel"
    ADD CONSTRAINT "RankingDuel_pkey" PRIMARY KEY ("Name");


--
-- Name: RankingGvG RankingGvG_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingGvG"
    ADD CONSTRAINT "RankingGvG_pkey" PRIMARY KEY ("Guild");


--
-- Name: RankingIllusionTemple RankingIllusionTemple_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingIllusionTemple"
    ADD CONSTRAINT "RankingIllusionTemple_pkey" PRIMARY KEY ("Name");


--
-- Name: RankingKingGuild RankingKingGuild_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingKingGuild"
    ADD CONSTRAINT "RankingKingGuild_pkey" PRIMARY KEY ("Name");


--
-- Name: RankingKingPlayer RankingKingPlayer_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingKingPlayer"
    ADD CONSTRAINT "RankingKingPlayer_pkey" PRIMARY KEY ("Name");


--
-- Name: RankingPvpChampionship RankingPvpChampionship_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."RankingPvpChampionship"
    ADD CONSTRAINT "RankingPvpChampionship_pkey" PRIMARY KEY ("Name");


--
-- Name: ServerFirst ServerFirst_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."ServerFirst"
    ADD CONSTRAINT "ServerFirst_pkey" PRIMARY KEY ("Goal");


--
-- Name: T_CGuid T_CGuid_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."T_CGuid"
    ADD CONSTRAINT "T_CGuid_pkey" PRIMARY KEY ("GUID");


--
-- Name: T_FriendMail T_FriendMail_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."T_FriendMail"
    ADD CONSTRAINT "T_FriendMail_pkey" PRIMARY KEY ("GUID", "MemoIndex");


--
-- Name: T_FriendMain T_FriendMain_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."T_FriendMain"
    ADD CONSTRAINT "T_FriendMain_pkey" PRIMARY KEY ("GUID");


--
-- Name: T_PetItem_Info T_PetItem_Info_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."T_PetItem_Info"
    ADD CONSTRAINT "T_PetItem_Info_pkey" PRIMARY KEY ("ItemSerial");


--
-- Name: WarehouseGuild WarehouseGuild_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."WarehouseGuild"
    ADD CONSTRAINT "WarehouseGuild_pkey" PRIMARY KEY ("Guild");


--
-- Name: Warehouse Warehouse_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."Warehouse"
    ADD CONSTRAINT "Warehouse_pkey" PRIMARY KEY ("AccountID");


--
-- Name: WeeklyContestWinner WeeklyContestWinner_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."WeeklyContestWinner"
    ADD CONSTRAINT "WeeklyContestWinner_pkey" PRIMARY KEY ("Id");


--
-- Name: WeeklyContest WeeklyContest_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."WeeklyContest"
    ADD CONSTRAINT "WeeklyContest_pkey" PRIMARY KEY ("Event");


--
-- Name: chat_log_at; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX chat_log_at ON mu_runtime.chat_log USING btree (at);


--
-- Name: chat_log_character; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX chat_log_character ON mu_runtime.chat_log USING btree (character_name, id);


--
-- Name: cheat_signs_day; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX cheat_signs_day ON mu_runtime.cheat_signs USING btree (day);


--
-- Name: coin_events_account; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX coin_events_account ON mu_runtime.coin_events USING btree (account_id, id);


--
-- Name: coin_events_at; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX coin_events_at ON mu_runtime.coin_events USING btree (at);


--
-- Name: event_entries_round; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX event_entries_round ON mu_runtime.event_entries USING btree (round);


--
-- Name: ground_items_expiry; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX ground_items_expiry ON mu_runtime.ground_items USING btree (expires_at);


--
-- Name: item_events_at; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX item_events_at ON mu_runtime.item_events USING btree (at);


--
-- Name: item_events_character; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX item_events_character ON mu_runtime.item_events USING btree (character_name, at);


--
-- Name: item_events_serial; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX item_events_serial ON mu_runtime.item_events USING btree (serial);


--
-- Name: session_leases_expiry; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX session_leases_expiry ON mu_runtime.session_leases USING btree (expires_at);


--
-- Name: session_leases_server; Type: INDEX; Schema: mu_runtime; Owner: -
--

CREATE INDEX session_leases_server ON mu_runtime.session_leases USING btree (server_code);


--
-- Name: EventRankingHistory_Event_EndedAt_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "EventRankingHistory_Event_EndedAt_idx" ON public."EventRankingHistory" USING btree ("Event", "EndedAt");


--
-- Name: IX_MEMB_CREDITS_lower; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "IX_MEMB_CREDITS_lower" ON public."MEMB_CREDITS" USING btree (lower((memb___id)::text));


--
-- Name: WeeklyContestWinner_EndedAt_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "WeeklyContestWinner_EndedAt_idx" ON public."WeeklyContestWinner" USING btree ("EndedAt");


--
-- Name: character_account; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX character_account ON public."Character" USING btree ("AccountID");


--
-- Name: character_name_lower; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX character_name_lower ON public."Character" USING btree (lower(("Name")::text));


--
-- Name: extwarehouse_number; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX extwarehouse_number ON public."ExtWarehouse" USING btree ("AccountID", "Number");


--
-- Name: friend_list_friend; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX friend_list_friend ON public."T_FriendList" USING btree ("FriendGuid");


--
-- Name: friend_list_guid; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX friend_list_guid ON public."T_FriendList" USING btree ("GUID");


--
-- Name: friend_main_name; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX friend_main_name ON public."T_FriendMain" USING btree ("Name");


--
-- Name: guild_name_lower; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX guild_name_lower ON public."Guild" USING btree (lower(("G_Name")::text));


--
-- Name: memb_info_id_lower; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX memb_info_id_lower ON public."MEMB_INFO" USING btree (lower((memb___id)::text));


--
-- Name: wait_friend_guid; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX wait_friend_guid ON public."T_WaitFriend" USING btree ("GUID");


--
-- Name: MEMB_INFO site_password; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER site_password BEFORE INSERT OR UPDATE OF memb__pwd ON public."MEMB_INFO" FOR EACH ROW WHEN (((SESSION_USER = 'mu_web_game'::name) AND ((new.memb__pwd)::text !~ '^\$2[aby]\$\d\d\$[./A-Za-z0-9]{53}$'::text))) EXECUTE FUNCTION mu_runtime.site_password();


--
-- Name: CustomNpcQuest CustomNpcQuest_Name_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomNpcQuest"
    ADD CONSTRAINT "CustomNpcQuest_Name_fkey" FOREIGN KEY ("Name") REFERENCES public."Character"("Name") DEFERRABLE;


--
-- Name: CustomQuest CustomQuest_Name_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."CustomQuest"
    ADD CONSTRAINT "CustomQuest_Name_fkey" FOREIGN KEY ("Name") REFERENCES public."Character"("Name") DEFERRABLE;


--
-- PostgreSQL database dump complete
--

\unrestrict WByYqNxKJXmWc6gz2EODibT0jRP75LR6faulfdYHVJkFmRp0ueOzffxdOA0ZGAr

