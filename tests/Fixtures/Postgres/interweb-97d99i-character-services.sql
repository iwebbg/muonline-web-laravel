-- Copy of the server's migration 044 (character services): what the game database does by itself when the
-- website writes a new name or another class. Delete this file, and its mount in
-- docker/docker-compose.integration-test-interweb.yaml, once interweb-97d99i-schema.sql has been re-dumped
-- from a server at migration 044 or later.
ALTER TABLE mu_runtime.fruit_points DROP CONSTRAINT fruit_points_character_name_foreign;
ALTER TABLE mu_runtime.fruit_points ADD CONSTRAINT fruit_points_character_name_foreign
  FOREIGN KEY (character_name) REFERENCES public."Character"("Name") ON UPDATE CASCADE ON DELETE CASCADE;

CREATE FUNCTION mu_runtime.character_renamed() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path=pg_catalog AS $$
BEGIN
  -- Leftovers of a deleted character that had the new name.
  DELETE FROM public."EventRanking" WHERE "CharacterName" = NEW."Name";
  DELETE FROM public."EVENT_INFO" WHERE "AccountID" = NEW."AccountID" AND "CharacterName" = NEW."Name";
  DELETE FROM public."EVENT_INFO_BC" WHERE "AccountID" = NEW."AccountID" AND "CharacterName" = NEW."Name";
  UPDATE public."EventRanking" SET "CharacterName" = NEW."Name" WHERE "CharacterName" = OLD."Name";
  UPDATE public."EVENT_INFO" SET "CharacterName" = NEW."Name"
    WHERE "AccountID" = NEW."AccountID" AND "CharacterName" = OLD."Name";
  UPDATE public."EVENT_INFO_BC" SET "CharacterName" = NEW."Name"
    WHERE "AccountID" = NEW."AccountID" AND "CharacterName" = OLD."Name";
  RETURN NULL;
END $$;
CREATE TRIGGER character_renamed AFTER UPDATE OF "Name" ON public."Character"
  FOR EACH ROW WHEN (OLD."Name" IS DISTINCT FROM NEW."Name") EXECUTE FUNCTION mu_runtime.character_renamed();

CREATE FUNCTION mu_runtime.site_class_changed() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path=pg_catalog AS $$
DECLARE
  family integer := NEW."Class" / 16;
  skills bytea := decode(repeat('ff0000', 20), 'hex');
BEGIN
  IF octet_length(NEW."Inventory") >= 120 THEN
    FOR slot IN 0..11 LOOP
      IF get_byte(NEW."Inventory", slot * 10) <> 255 OR get_byte(NEW."Inventory", slot * 10 + 7) < 128 THEN
        RAISE EXCEPTION 'equipped_items' USING ERRCODE = 'MU001';
      END IF;
    END LOOP;
  END IF;
  NEW."MagicList" := CASE WHEN family = 0 THEN set_byte(skills, 0, 17) ELSE skills END;
  NEW."MaxLife" := greatest(1, (NEW."Vitality" - (ARRAY[15,25,20,26])[family + 1]) * (ARRAY[1,3,2,2])[family + 1]
    + (NEW."cLevel" - 1) * (ARRAY[1,2,1,1])[family + 1] + (ARRAY[60,110,80,110])[family + 1]);
  NEW."MaxMana" := greatest(1, (NEW."Energy" - (ARRAY[30,10,15,26])[family + 1]) * (ARRAY[2,1,1.5,2])[family + 1]
    + (NEW."cLevel" - 1) * (ARRAY[2,0.5,1.5,1])[family + 1] + (ARRAY[60,20,30,60])[family + 1]);
  NEW."Life" := NEW."MaxLife";
  NEW."Mana" := NEW."MaxMana";
  RETURN NEW;
END $$;
CREATE TRIGGER site_class_changed BEFORE UPDATE OF "Class" ON public."Character"
  FOR EACH ROW WHEN (session_user = 'mu_web_game' AND OLD."Class" / 16 <> NEW."Class" / 16)
  EXECUTE FUNCTION mu_runtime.site_class_changed();
