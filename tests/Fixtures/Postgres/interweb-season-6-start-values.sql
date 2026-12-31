-- Starting rows of the Interweb Season 6 server after its migrations 001-022 (002, 003 and 022 write them), without
-- the starting items and skills.
-- WZ_GetItemSerial needs the GameServerInfo row; DefaultClassType holds the starting stats and home places.

INSERT INTO public."DefaultClassType" ("Class", "Level", "LevelUpPoint", "Strength", "Dexterity", "Vitality", "Energy", "Leadership", "Life", "MaxLife", "Mana", "MaxMana", "MapNumber", "MapPosX", "MapPosY") VALUES (0, 1, 0, 18, 18, 15, 30, 0, 60, 60, 60, 60, 0, 138, 125);
INSERT INTO public."DefaultClassType" ("Class", "Level", "LevelUpPoint", "Strength", "Dexterity", "Vitality", "Energy", "Leadership", "Life", "MaxLife", "Mana", "MaxMana", "MapNumber", "MapPosX", "MapPosY") VALUES (16, 1, 0, 28, 20, 25, 10, 0, 110, 110, 20, 20, 0, 138, 125);
INSERT INTO public."DefaultClassType" ("Class", "Level", "LevelUpPoint", "Strength", "Dexterity", "Vitality", "Energy", "Leadership", "Life", "MaxLife", "Mana", "MaxMana", "MapNumber", "MapPosX", "MapPosY") VALUES (32, 1, 0, 22, 25, 20, 15, 0, 80, 80, 30, 30, 3, 172, 97);
INSERT INTO public."DefaultClassType" ("Class", "Level", "LevelUpPoint", "Strength", "Dexterity", "Vitality", "Energy", "Leadership", "Life", "MaxLife", "Mana", "MaxMana", "MapNumber", "MapPosX", "MapPosY") VALUES (48, 1, 0, 26, 26, 26, 26, 0, 110, 110, 60, 60, 0, 138, 125);
INSERT INTO public."DefaultClassType" ("Class", "Level", "LevelUpPoint", "Strength", "Dexterity", "Vitality", "Energy", "Leadership", "Life", "MaxLife", "Mana", "MaxMana", "MapNumber", "MapPosX", "MapPosY") VALUES (64, 1, 0, 26, 20, 20, 15, 25, 90, 90, 40, 40, 0, 138, 125);
INSERT INTO public."DefaultClassType" ("Class", "Level", "LevelUpPoint", "Strength", "Dexterity", "Vitality", "Energy", "Leadership", "Life", "MaxLife", "Mana", "MaxMana", "MapNumber", "MapPosX", "MapPosY") VALUES (80, 1, 0, 21, 21, 18, 23, 0, 70, 70, 40, 40, 51, 50, 225);
INSERT INTO public."DefaultClassType" ("Class", "Level", "LevelUpPoint", "Strength", "Dexterity", "Vitality", "Energy", "Leadership", "Life", "MaxLife", "Mana", "MaxMana", "MapNumber", "MapPosX", "MapPosY") VALUES (96, 1, 0, 32, 27, 25, 20, 0, 100, 100, 40, 40, 0, 138, 125);
INSERT INTO public."GameServerInfo" ("Number", "ItemCount", "ZenCount", "AceItemCount") VALUES (0, 0, 0, 0);
