<?php

/**
 * English text of the Interweb Season 6 event guides, read by InterwebEventGuideSeeder.
 *
 * Every number was taken from the settings that the game server ships with.
 * The Bulgarian file has the same keys in the same order.
 */

return [
    'headings' => [
        'what' => 'WHAT IT IS',
        'when' => 'WHEN IT IS',
        'who' => 'WHO CAN TAKE PART',
        'enter' => 'HOW TO ENTER',
        'play' => 'HOW TO PLAY',
        'reward' => 'HOW TO WIN AND WHAT YOU GET',
        'out' => 'WHAT PUTS YOU OUT',
        'commands' => 'COMMANDS',
    ],
    'overview' => [
        'title' => 'All events and commands',
        'excerpt' => 'A short list of every event on the server: when it is by default, where it is and which commands it uses.',
        'body' => <<<'TEXT'
Here are all the events of the server. Each one has its own guide with the rules and the rewards.

The times below are the default ones, by the clock of the server. Always check the exact time on the “Events” page.

EVERY DAY AT A FIXED TIME
• 08:00 – Common Goal, until midnight
• 10:00 – Lucky Mixes (better chance for +10 and +11), 5 minutes
• 12:00 – Party Bonus (more experience in a party), 30 minutes
• 15:00 – Lucky Jewels (better chance for Jewels of Soul and Life), 5 minutes
• 17:00 – Quiz
• 18:00 – Find Event
• 18:30 – Bounty
• 19:00 – Sky Event
• 19:30 – Infection
• 20:00 – Drop Event
• 20:30 – World Boss
• 21:00 – Happy Hour, and on Sunday and Monday also at 19:00
• 21:00 – PK Tournament
• 21:30 – Last Survivor
• 22:00 – Race Event
• 22:30 – Town Defence
• 23:00 – King of the Hill

SEVERAL TIMES A DAY
• Devil Square – 00:00, 04:00, 08:00, 12:00, 16:00, 20:00
• Golden Invasion – 00:30, 04:30, 08:30, 12:30, 16:30, 20:30
• Blood Castle – 01:00, 05:00, 09:00, 13:00, 17:00, 21:00
• Red Dragon – 01:30, 05:30, 09:30, 13:30, 17:30, 21:30
• Chaos Castle – 02:00, 06:00, 10:00, 14:00, 18:00, 22:00
• White Wizard – 02:30, 06:30, 10:30, 14:30, 18:30, 22:30
• Illusion Temple – 03:30, 07:30, 11:30, 15:30, 19:30, 23:30
• Golden Titan and Death King – every hour
• Kanturu – 03:00, 11:00, 19:00, if the Refinery Tower is not open

ON CERTAIN DAYS
• Crywolf – Wednesday and Saturday at 20:30
• Castle Siege – the battle is on Saturday at 20:00, but the guilds prepare all week

AT ANY TIME
• Doppelganger – at Lugard in Elbeland
• Imperial Guardian – at Adviser Jerinteu in Devias
• Kalima – with a Lost Map
• Raklion – when the hatchery is open
• Golden Archer – in Lorencia and Devias
• Battle Soccer – when two guilds agree
• Boxes – ordinary monsters drop them

COMMANDS
• /pkjoin – signs you up for the PK Tournament
• /pkleave – takes you off its list
• /survivor – signs you up for Last Survivor
• /survivor off – takes you off its list
• /infection – signs you up for Infection
• /infection off – takes you off its list
• /sky – signs you up for Sky Event
• /sky off – takes you off its list
• /bounty yes – you agree to be the target when the server asks you
• /bounty no – you refuse
• /battlesoccer GuildName – a guild master challenges another guild
• /warend – a guild master gives the match up

The other events have no command. You enter through an NPC, with a ticket, or you simply go to the place. The guide of each event says how.

CREDITS
Some events give credits. They go to your account and you can see them on the website.
TEXT,
    ],
    'guides' => [
        'devil-square' => [
            'title' => 'Devil Square',
            'excerpt' => '20 minutes against waves of monsters. The more points you collect, the better your place and reward.',
            'what' => 'An arena where monsters never stop coming. Players are ranked by points. There are seven squares by level.',
            'when' => 'By default every 4 hours: 00:00, 04:00, 08:00, 12:00, 16:00 and 20:00. The entrance is open for 5 minutes and the game lasts 20. See the exact time on the “Events” page.',
            'who' => [
                'Square 1: level 15–130',
                'Square 2: level 131–180',
                'Square 3: level 181–230',
                'Square 4: level 231–280',
                'Square 5: level 281–330',
                'Square 6: level 331–400',
                'Square 7: only master characters',
                'Magic Gladiator, Dark Lord and Rage Fighter enter earlier: 10–110, 111–160, 161–210, 211–260, 261–310 and 311–400.',
                'Each square has room for 10 players. Murderers are not let in.',
            ],
            'enter' => [
                "You need a Devil's Invitation of the level of your square.",
                "Collect a Devil's Eye and a Devil's Key of the same level. Monsters drop them rarely, the stronger ones with a higher level.",
                'Mix both with 1 Jewel of Chaos at the Chaos Goblin in Noria. The chance is 80% for level 1 to 4 and 70% for level 5 to 7.',
                'The mix costs from 100,000 Zen for level 1 to 2,000,000 Zen for level 7.',
                'While the entrance is open, talk to Charon in Noria (171,105).',
            ],
            'play' => [
                'Enter before the entrance closes. Your invitation is taken.',
                'Kill monsters. Each kill gives as many points as the number of your square.',
                'New kinds of monsters come around the 5th and the 12th minute.',
                'In the 15th minute the bosses come.',
                'Stay inside to the end.',
            ],
            'reward' => [
                'At the end everybody inside gets experience and Zen by their place.',
                'The first place gets from 6,000 experience and 30,000 Zen in square 1 to 26,000 experience and 150,000 Zen in square 7.',
                'The last places get from 1,000 experience and 15,000 Zen in square 1 to 20,000 experience and 90,000 Zen in square 7.',
                'A party gets more experience from the monsters here.',
                'The monsters here leave no Zen.',
            ],
            'out' => [
                'Death. It costs no experience here.',
                'Leaving the square or the game. You cannot come back.',
            ],
            'commands' => 'No commands. You enter with an invitation at Charon.',
        ],
        'blood-castle' => [
            'title' => 'Blood Castle',
            'excerpt' => 'Break through the castle and bring back the weapon of the Archangel within 20 minutes.',
            'what' => 'A castle that you take step by step. Whoever brings the weapon back to the Archangel wins for the whole party. There are eight castles by level.',
            'when' => 'By default every 4 hours: 01:00, 05:00, 09:00, 13:00, 17:00 and 21:00. The entrance is open for 5 minutes and the game lasts up to 20. See the exact time on the “Events” page.',
            'who' => [
                'Castle 1: level 15–80',
                'Castle 2: level 81–130',
                'Castle 3: level 131–180',
                'Castle 4: level 181–230',
                'Castle 5: level 231–280',
                'Castle 6: level 281–330',
                'Castle 7: level 331–400',
                'Castle 8: only master characters',
                'Magic Gladiator, Dark Lord and Rage Fighter enter earlier: 10–60, 61–110, 111–160, 161–210, 211–260, 261–310 and 311–400.',
                'Each castle has room for 10 players. Murderers are not let in.',
            ],
            'enter' => [
                'You need an Invisibility Cloak of the level of your castle.',
                'Collect a Scroll of Archangel and a Blood Bone of the same level. Monsters drop them rarely.',
                'Mix both with 1 Jewel of Chaos at the Chaos Goblin in Noria. The chance is 80%.',
                'The mix costs from 50,000 Zen for level 1 to 1,050,000 Zen for level 8.',
                'While the entrance is open, talk to the Messenger of Archangel in Devias (209,30).',
            ],
            'play' => [
                'Kill 40 monsters for each player inside. Then the bridge opens.',
                'Cross the bridge and break the Castle Gate.',
                'Kill 2 sorcerers for each player. Then the statue of crystal appears.',
                'Break the statue. The weapon of the Archangel falls from it.',
                'Carry the weapon back to the Archangel at the beginning.',
            ],
            'reward' => [
                'The player who brings the weapon back wins together with the party.',
                'The winners get from 5,000 experience in castle 1 to 40,000 in castle 8, and more for every second that is left.',
                'The winners get from 20,000 to 250,000 Zen. The others get from 10,000 to 120,000 Zen.',
                'Each winner who is alive also gets a Jewel of Chaos.',
                'Breaking the gate and the statue gives extra experience.',
            ],
            'out' => [
                'Death. It costs no experience here.',
                'Leaving the castle or the game. You cannot come back.',
                'If the weapon is not back in time, nobody wins.',
            ],
            'commands' => 'No commands. You enter with an Invisibility Cloak at the Messenger.',
        ],
        'chaos-castle' => [
            'title' => 'Chaos Castle',
            'excerpt' => 'Everybody against everybody and against the monsters, on ground that disappears. The last one alive wins.',
            'what' => 'A fight of up to 70 players, all in the same armor, among many monsters. The ground gets smaller and whoever falls off is out. There are seven castles by level.',
            'when' => 'By default every 4 hours: 02:00, 06:00, 10:00, 14:00, 18:00 and 22:00. The entrance is open for 5 minutes and the game lasts up to 10. See the exact time on the “Events” page.',
            'who' => [
                'Castle 1: level 15–49, costs 25,000 Zen',
                'Castle 2: level 50–119, costs 80,000 Zen',
                'Castle 3: level 120–179, costs 150,000 Zen',
                'Castle 4: level 180–239, costs 250,000 Zen',
                'Castle 5: level 240–299, costs 400,000 Zen',
                'Castle 6: level 300–400, costs 650,000 Zen',
                'Castle 7: only master characters, costs 1,000,000 Zen',
                'Magic Gladiator, Dark Lord and Rage Fighter enter earlier: 15–29, 30–99, 100–159, 160–219, 220–279 and 280–400.',
                'Murderers are not let in.',
            ],
            'enter' => [
                'Buy an Armor of Guardsman. Merchants in Lorencia, Noria, Devias and Elbeland sell it, for example Potion Girl Amy and Elf Lala.',
                'Get off your mount and take off any ring that changes your shape.',
                'While the entrance is open, use the armor from your inventory. There is no NPC.',
                'The server chooses the castle for your level and takes the armor and the Zen.',
            ],
            'play' => [
                'Fight alone. There are no parties here.',
                'Stay away from the edge. The ground gets smaller as more players and monsters die.',
                'Be careful near dead monsters: half of them explode and push you.',
                'Some monsters carry a Jewel of Bless or Soul. Pick it up quickly.',
                'Each monster gives 2 points and each player gives 1. The points decide if several are alive at the end.',
            ],
            'reward' => [
                'There is one winner: the last one alive or, when the time is up, the best one of those who live.',
                'In 90% of the cases the winner gets one jewel: Chaos, Bless, Soul, Creation or Life.',
                'From castle 2 on it can be an item of an ancient set: 20% in castle 2, up to 70% in castle 7.',
            ],
            'out' => [
                'Death or falling off the edge. It costs no experience here.',
                'Leaving the castle or the game. You cannot come back.',
            ],
            'commands' => 'No commands. You enter with the Armor of Guardsman.',
        ],
        'illusion-temple' => [
            'title' => 'Illusion Temple',
            'excerpt' => 'Two teams fight for the holy relic. Seven relics end the battle.',
            'what' => 'A battle of two teams. Each one tries to take the relic from the statue and to bring it to its own storage. There are six temples by level.',
            'when' => 'By default every 4 hours: 03:30, 07:30, 11:30, 15:30, 19:30 and 23:30. The entrance is open for 5 minutes and the game lasts up to 15. See the exact time on the “Events” page.',
            'who' => [
                'Temple 1: level 220–270, costs 3,000,000 Zen',
                'Temple 2: level 271–320, costs 4,000,000 Zen',
                'Temple 3: level 321–350, costs 5,000,000 Zen',
                'Temple 4: level 351–380, costs 6,000,000 Zen',
                'Temple 5: level 381–400, costs 7,000,000 Zen',
                'Temple 6: only master characters, costs 8,000,000 Zen',
                'The levels are the same for all classes.',
                'Each temple has room for 10 players. Murderers are not let in.',
            ],
            'enter' => [
                'You need a Scroll of Blood of the level of your temple.',
                'Collect an Old Scroll and an Illusion Sorcerer Covenant of the same level. Monsters from level 66 up drop them rarely.',
                'Mix both with 1 Jewel of Chaos at the Chaos Goblin in Noria. The chance is 70%.',
                'The mix costs from 3,000,000 Zen for level 1 to 13,000,000 Zen for level 6.',
                'While the entrance is open, talk to Mirage in Elbeland (55,243).',
            ],
            'play' => [
                'The server makes two teams by chance. You have 20 seconds to get ready.',
                'Touch the statue to take the relic.',
                'Carry it to the storage of your team. This is 1 point.',
                'If the carrier dies, the relic falls and anybody can take it.',
                'The next statue appears 5 seconds after a point.',
                'Kills give points for the special skills: 2 for a monster and 1 for a player. The skills protect you, hold an enemy in place, take you to the carrier or weaken the shield of an enemy.',
            ],
            'reward' => [
                'The team with 7 points wins at once. When the time is up, the team with more points wins, but it needs at least 2.',
                'The winners who are alive get from 100,000 experience in temple 1 to 600,000 in temple 6.',
            ],
            'out' => [
                'Death does not put you out. You stand up in the camp of your team.',
                'Leaving the temple or the game puts you out. You cannot come back.',
                'With fewer than 2 players the temple closes. The ticket and the Zen are not given back.',
            ],
            'commands' => 'No commands. You enter with a Scroll of Blood at Mirage.',
        ],
        'doppelganger' => [
            'title' => 'Doppelganger',
            'excerpt' => 'Hold back the monsters for 10 minutes, alone or with a party. At the end a chest with five rewards waits for you.',
            'what' => 'Monsters walk along a road to the magic circle. You must stop them. They are as strong as the strongest player inside.',
            'when' => 'At any time, while a place is free. Four parties can play at once. One game lasts 10 minutes.',
            'who' => 'Players of level 1–400, alone or in a party of up to 5. Murderers are not let in.',
            'enter' => [
                'You need a Mirror of Dimensions.',
                'Collect 5 pieces of Sign of Dimensions in one pile. They turn into the mirror. Monsters from level 32 up drop them very rarely.',
                'Talk to Lugard in Elbeland (49,216).',
                'Your party has 30 seconds to follow you.',
            ],
            'play' => [
                'Stand on the road and kill the monsters before they reach the circle.',
                'If 3 monsters reach it, you lose.',
                'In the 1st, 4th and 7th minute a butcher comes. Kill him and three chests appear. Open one of them, the others vanish. It may hold a jewel or monsters.',
                'Shortly before the 6th minute Ice Walker comes. Kill him within 60 seconds, or the next monsters are twice as strong.',
                'Hold on until the 10 minutes are over.',
            ],
            'reward' => [
                'After a victory a last chest appears. It gives 5 rewards.',
                'Most of them are jewels: Chaos, Bless, Soul, Life or Creation.',
                "With luck there is a Loch's Feather or a Crest of Monarch among them.",
            ],
            'out' => [
                'Death. The others go on without you.',
                'Leaving the map or the game.',
                '3 monsters in the magic circle.',
            ],
            'commands' => 'No commands. You enter with a Mirror of Dimensions at Lugard.',
        ],
        'imperial-guardian' => [
            'title' => 'Imperial Guardian',
            'excerpt' => 'A party clears the fortress zone by zone. Every day of the week has its own fortress and boss.',
            'what' => 'A fortress with several zones, closed by gates. The party has 10 minutes for each zone. The bosses leave pieces that open the big fortress on Sunday.',
            'when' => [
                'At any time, when the fortress is free. Only one party plays at a time.',
                'Monday and Thursday: fortress 1',
                'Tuesday and Friday: fortress 2',
                'Wednesday and Saturday: fortress 3',
                'Sunday: fortress 4',
            ],
            'who' => 'Parties of 2 to 5 players of level 150–400. You cannot enter alone. Murderers are not let in.',
            'enter' => [
                "From Monday to Saturday you need Gaion's Order. Collect 5 pieces of Suspicious Scrap of Paper in one pile and they turn into it. Monsters from level 32 up drop them very rarely.",
                'On Sunday you need a Complete Secromicon.',
                'For it, mix the six different Secromicon fragments with 1,000,000 Zen at the Chaos Goblin. The mix always works.',
                'Talk to Adviser Jerinteu in Devias (229,221).',
                'Your party has 60 seconds to enter.',
            ],
            'play' => [
                'Kill all monsters of the zone. Only then can the gate be hit.',
                'Break the gate and go on.',
                'There is a pause of 1 minute between two zones.',
                'In the last zone kill the boss.',
            ],
            'reward' => [
                'Clearing the fortress gives 100,000 experience, and 200,000 on Sunday.',
                'From Monday to Saturday the boss of the day leaves 1 to 3 Secromicon fragments. Each day has a different one.',
            ],
            'out' => [
                'The time of a zone is over.',
                'Death or leaving the fortress or the game.',
            ],
            'commands' => 'No commands. You enter with the ticket at Adviser Jerinteu.',
        ],
        'castle-siege' => [
            'title' => 'Castle Siege',
            'excerpt' => 'The battle of the guilds for the castle in Valley of Loren. It takes a whole week to prepare and 2 hours to decide.',
            'what' => 'Guilds fight for the castle. Up to three alliances attack the guild that owns it. Whoever holds it at the end owns it for the next week.',
            'when' => [
                'These are the default times. See the exact ones on the “Events” page.',
                'Registration: from Saturday 22:05 until the night of Monday to Tuesday, 00:00',
                'Signs of Lord: the whole of Wednesday',
                'The sides are chosen: Friday 00:00',
                'Valley of Loren gets ready: Saturday 18:00',
                'Battle: Saturday 20:00 to 22:00',
            ],
            'who' => [
                'The guild master registers the guild. In an alliance it is the master of the leading guild.',
                'The master needs level 200, with the master levels counted.',
                'The guild needs at least 20 members.',
                'The guild that owns the castle does not register. It defends.',
            ],
            'enter' => [
                'Go to Valley of Loren through the gate in Lorencia (239,14).',
                'The master talks to a Guardsman there (86,61) and registers.',
                'On Wednesday hand in the Signs of Lord at the same NPC.',
                'On Friday the server chooses the attackers. It counts the signs, the members and the level of the master.',
                'After that the alliances cannot change until the battle is over.',
            ],
            'play' => [
                'Break the gates and the guardian statues. All statues must fall before the throne room can be reached.',
                'Drink a siege potion first. Without it your blows on gates and statues do only 5% of their damage. With a Potion of Bless they do 120%, with a Potion of Soul 100%.',
                'Two players of one side stand on the two Crown Switches and hold them.',
                'The guild master of that side stands at the Crown for 30 seconds.',
                'Then the castle is theirs and the sides change. The others can take it back until 22:00.',
                'Each guild can place one Life Stone. It heals its people nearby.',
            ],
            'reward' => [
                'The guild that holds the castle at the end owns it for a week.',
                'The owner sets a tax of up to 3% on shops and mixes.',
                'The owner repairs and improves the gates and statues at the Senior.',
                'The owner can go to the Land of Trials, where monsters can drop a Jewel of Guardian.',
                'Once a day the master can make a special mix for 30 Jewels of Guardian, 30 Jewels of Bless, 30 Jewels of Soul and 1,000,000,000 Zen.',
            ],
            'out' => [
                'Death does not put you out. Come back and fight on.',
                'Nobody can leave a guild during the battle.',
                'The guild can withdraw its registration until the Signs of Lord are over.',
            ],
            'commands' => 'No commands. Everything is done at the NPCs in Valley of Loren.',
        ],
        'crywolf-fortress' => [
            'title' => 'Crywolf Fortress',
            'excerpt' => 'The whole server defends the statue of the holy wolf from Balgass. A victory helps everybody until the next battle.',
            'what' => 'The army of Balgass attacks the Crywolf Fortress. Elves hold the five altars that protect the statue, and the others fight.',
            'when' => 'By default on Wednesday and Saturday. The first message comes at 20:30, the altars open at 20:45 and the attack begins at 20:47. The battle lasts 15 minutes. See the exact time on the “Events” page.',
            'who' => [
                'All players can fight.',
                'Only elves of level 260 or more can hold an altar. An elf on a mount cannot hold it.',
            ],
            'enter' => [
                'There is no ticket. Go to Valley of Loren through the gate in Lorencia (239,14).',
                'From there the gate at 161,37 leads to Crywolf. Crywolf is not on the warp list.',
            ],
            'play' => [
                'When the altars open, an elf stands on each of them and waits 5 seconds for the contract.',
                'Protect the elves. Each altar can be taken only twice.',
                'Kill the Dark Elves and their groups.',
                'After 5 minutes the army begins to attack the statue.',
                'After 10 minutes Balgass himself comes. Kill him before the time is up.',
            ],
            'reward' => [
                'You win when Balgass is dead. If no altar is held, the battle is lost at once.',
                'After a victory the mixes for event tickets have a 5% better chance, and all monsters have only 90% of their life until the next battle.',
                'Everybody in the battle gets experience by their points, up to 1,800,000. After a defeat it is 10% of that.',
                'After a victory the five best players and the elves on the altars get a Jewel of Bless.',
                'After a defeat most townspeople are gone from Crywolf until the next victory.',
            ],
            'out' => [
                'Death does not put you out and costs no experience. Come back and fight on.',
                'If you leave the map before the end, you get nothing.',
            ],
            'commands' => 'No commands. Simply go to the fortress.',
        ],
        'kanturu' => [
            'title' => 'Kanturu: Maya and Nightmare',
            'excerpt' => 'Up to 15 strong players fight the hands of Maya and then Nightmare. The prize is the open Refinery Tower.',
            'what' => 'A long battle in Kanturu. First come the left and the right hand of Maya, then both together and at the end Nightmare.',
            'when' => 'By default the battle can begin at 03:00, 11:00 and 19:00. After a victory the Refinery Tower is open for 23 hours and there is no new battle until it closes.',
            'who' => 'Up to 15 players of level 350–400. Murderers are not let in.',
            'enter' => [
                'Wear a Moonstone Pendant. Monsters in Kanturu Relics drop it very rarely.',
                'Have wings, a Dinorant or a Fenrir. You cannot enter on a Uniria or with a ring that changes your shape.',
                'Go to Kanturu Relics. The warp needs level 230 and 12,000 Zen.',
                'Talk to the Gateway Machine (141,191).',
            ],
            'play' => [
                'Kill the monsters and then the left hand of Maya. You have 15 minutes.',
                'Do the same with the right hand. You have 15 minutes.',
                'Then both hands come together. You have 20 minutes.',
                'Between the parts there are pauses of 2 minutes. Other players can join then.',
                'At the end kill Nightmare within 20 minutes. He jumps to another place and calls helpers.',
                'Keep the pendant on all the time. Without it the storm of Maya kills you.',
            ],
            'reward' => [
                'When Nightmare is dead, the Refinery Tower opens for 23 hours.',
                'Any player of level 350 can go in, without a pendant.',
                'Inside, Elphis turns Gemstones into Jewels of Harmony. The chance is 80%.',
            ],
            'out' => [
                'Death.',
                'A worn-out pendant. It loses 1 point of durability each minute.',
                'The time of a part is over.',
            ],
            'commands' => 'No commands. You enter at the Gateway Machine.',
        ],
        'raklion' => [
            'title' => 'Raklion: Selupan',
            'excerpt' => 'Break the eggs in the hatchery and fight Selupan, the boss of Raklion.',
            'what' => 'Selupan is a boss of level 145 with 4,800,000 life. It sleeps in the hatchery of Raklion and wakes up when all eggs are broken.',
            'when' => 'There is no fixed time. It begins when players break the eggs. After a battle the hatchery stays closed for 12 hours.',
            'who' => 'All players who can reach Raklion. It is for strong parties.',
            'enter' => [
                'Use the warp to Raklion. It needs level 280 and 15,000 Zen.',
                'Or walk through the gate in Devias (52,92). It needs level 240.',
                'The hatchery is behind the gate at 171,23 in Raklion.',
            ],
            'play' => [
                'Break all eggs. Each one has 40,000 life.',
                '5 seconds later Selupan appears.',
                'The gate closes 5 minutes after that. Only those who are inside fight on.',
                'It poisons, freezes, jumps to players, heals itself and calls helpers. The less life it has, the angrier it gets.',
                'Keep at least one fighter alive until Selupan falls.',
            ],
            'reward' => 'Selupan leaves the usual items for a monster of her level. There is no special reward.',
            'out' => [
                'If all fighters die or leave, the battle is lost.',
                'After a victory you can stay 5 more minutes.',
            ],
            'commands' => 'No commands.',
        ],
        'kalima' => [
            'title' => 'Kalima',
            'excerpt' => 'Seven dark maps that you open with a Lost Map. Kundun himself waits in the last one.',
            'what' => 'Kalima has seven levels. You open a gate to them yourself and take your party with you. In the seventh one waits Kundun with 5,000,000 life.',
            'when' => 'At any time. You need only a Lost Map.',
            'who' => 'The Lost Map asks for no character level, but the monsters are strong. One gate lets up to 5 players through.',
            'enter' => [
                'Collect 5 pieces of Symbol of Kundun of the same level in one pile. They turn into a Lost Map of that level.',
                'Symbols +1 fall from monsters of level 25–46, +2 from 47–65, +3 from 66–77, +4 from 78–84, +5 from 85–91, +6 from 92–107 and +7 from 108 up.',
                'Throw the map on the ground outside the town. A gate opens for 60 seconds.',
                'You and the members of your party who stand right next to it can go through.',
                'The gate closes if its owner dies or leaves.',
            ],
            'play' => [
                'Kill the monsters and look for the Illusion of Kundun.',
                'When it falls in Kalima 1 to 6, a gate to the next level opens 10 seconds later.',
                'In Kalima 7 fight Kundun himself.',
                'At the entrance you can buy potions from Oracle Layla.',
            ],
            'reward' => 'You fight strong monsters away from the others, and the next level opens without a new map.',
            'out' => 'Death takes you back to town. For a new visit you need a new map.',
            'commands' => 'No commands.',
        ],
        'golden-invasion' => [
            'title' => 'Golden Invasion',
            'excerpt' => 'Golden monsters appear on several maps and leave boxes with items.',
            'what' => 'Golden monsters come to the open maps. Each one leaves a box for the player who kills it.',
            'when' => 'By default every 4 hours: 00:30, 04:30, 08:30, 12:30, 16:30 and 20:30. It lasts 30 minutes. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'No ticket is needed. Go to one of the maps and look for the golden monsters.',
            'play' => [
                'In Lorencia look for 20 Golden Budge Dragons. They leave a Box of Luck.',
                'In Noria look for 20 Golden Goblins. They leave a Box of Kundun +1.',
                'In Devias look for 20 Golden Soldiers and 10 Golden Titans. They leave a Box of Kundun +2.',
                'In Lorencia, Noria or Devias look for 10 Golden Dragons. They leave a Box of Kundun +3.',
                'In Atlans look for 20 Golden Vepars and 10 Golden Lizard Kings. They leave a Box of Kundun +4.',
                'In Tarkan look for 20 Golden Wheels and 10 Golden Tantalloses. They leave a Box of Kundun +5.',
            ],
            'reward' => [
                'Throw the box on the ground to open it.',
                'A Box of Kundun gives an excellent item in 20% of the cases, otherwise from 50,000 to 250,000 Zen.',
            ],
            'out' => 'When the time is up, the monsters that are left go away.',
            'commands' => 'No commands.',
        ],
        'red-dragon-invasion' => [
            'title' => 'Red Dragon',
            'excerpt' => 'Five Red Dragons fly over one map for 5 minutes. Each one leaves Zen or a jewel.',
            'what' => 'Five Red Dragons of level 60 with 15,000 life come to one map.',
            'when' => 'By default every 4 hours: 01:30, 05:30, 09:30, 13:30, 17:30 and 21:30. It lasts 5 minutes. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'No ticket is needed. The dragons come to one of three maps: Lorencia, Noria or Devias. Follow the messages in the game.',
            'play' => [
                'Go to the map of the dragons.',
                'Look for them outside the town.',
                'Do as much damage as you can. A killed dragon comes back while the event lasts.',
            ],
            'reward' => [
                'The reward belongs to the player who has done the most damage.',
                'Usually it is 4 piles of 10,000 Zen.',
                'In 25% of the cases it is a Jewel of Bless or a Jewel of Soul instead.',
                'This event gives no credits.',
            ],
            'out' => 'After 5 minutes the dragons fly away.',
            'commands' => 'No commands.',
        ],
        'white-wizard-invasion' => [
            'title' => 'White Wizard',
            'excerpt' => 'The White Wizard comes with a band of ogres. Whoever kills him always gets a Jewel of Bless.',
            'what' => 'The White Wizard, level 87 with 26,000 life, comes to one map with 15 Ogre Soldiers and 10 Ogre Archers.',
            'when' => 'By default every 4 hours: 02:30, 06:30, 10:30, 14:30, 18:30 and 22:30. It lasts 30 minutes. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'No ticket is needed. They come to one of three maps: Lorencia, Noria or Devias. Follow the messages in the game.',
            'play' => [
                'Go to the map and look for them outside the town.',
                'Kill the ogres around the wizard.',
                'Kill the White Wizard.',
            ],
            'reward' => [
                'The White Wizard always leaves a Jewel of Bless.',
                "Each ogre leaves a Wizard's Ring in 80% of the cases.",
            ],
            'out' => 'After 30 minutes those who are left go away.',
            'commands' => 'No commands.',
        ],
        'golden-titan-death-king' => [
            'title' => 'Golden Titan and Death King',
            'excerpt' => 'Every hour golden monsters come to Devias and Death Kings to Lorencia or Noria.',
            'what' => 'A small invasion that comes every hour: Golden Titans with Golden Soldiers and Death Kings with Death Bones.',
            'when' => 'By default every hour, on the hour: 00:00, 01:00, 02:00 and so on. It lasts 55 minutes. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'No ticket is needed. Go to the map and look for them outside the town.',
            'play' => [
                'In Devias look for 5 Golden Titans and 5 Golden Soldiers.',
                'In Lorencia or Noria look for 5 Death Kings and 5 Death Bones. Every time they choose one of the two maps.',
                'Kill them before they go away.',
            ],
            'reward' => 'The Golden Titans leave a Box of Kundun +2. Throw it on the ground to open it.',
            'out' => 'After 55 minutes those who are left go away.',
            'commands' => 'No commands.',
        ],
        'happy-hour' => [
            'title' => 'Happy Hour',
            'excerpt' => 'One hour with 50% more experience and 10% more items for everybody.',
            'what' => 'A bonus for the whole server. Everybody gets more experience and monsters leave items more often.',
            'when' => 'By default every day at 21:00. On Sunday and Monday also at 19:00. It lasts 60 minutes. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'You do not sign up. The bonus works everywhere by itself.',
            'play' => [
                'Be in the game when it begins.',
                'Kill monsters as usual.',
            ],
            'reward' => [
                '50% more experience',
                '10% better chance of items from monsters',
            ],
            'out' => 'Nothing. After an hour everything is as usual.',
            'commands' => 'No commands.',
        ],
        'party-bonus' => [
            'title' => 'Party Bonus',
            'excerpt' => 'Half an hour with 10% more experience for players in a party.',
            'what' => 'A bonus for those who play together.',
            'when' => 'By default every day at 12:00. It lasts 30 minutes. See the exact time on the “Events” page.',
            'who' => 'All players in a party.',
            'enter' => 'You do not sign up. It is enough to be in a party.',
            'play' => [
                'Make a party or join one.',
                'Kill monsters close to each other, so that you share the experience.',
            ],
            'reward' => '10% more experience for the party. It is added to what a party gets anyway.',
            'out' => 'If you leave the party, you lose the bonus.',
            'commands' => 'No commands.',
        ],
        'lucky-jewels-mixes' => [
            'title' => 'Lucky Jewels and Lucky Mixes',
            'excerpt' => 'Twice a day for 5 minutes the chance to improve your items is better.',
            'what' => 'Two short bonuses. One is for the Jewel of Soul and the Jewel of Life, the other for +10 and +11 at the Chaos Machine.',
            'when' => 'By default every day: Lucky Mixes at 10:00 and Lucky Jewels at 15:00. Each one lasts 5 minutes. See the exact time on the “Events” page.',
            'who' => 'All players.',
            'enter' => 'You do not sign up. The bonus works by itself.',
            'play' => [
                'Prepare the items and the jewels before the time.',
                'At 10:00 be at the Chaos Goblin in Noria (180,103).',
                'At 15:00 use the jewels from your inventory, wherever you are.',
            ],
            'reward' => [
                'Lucky Mixes: 10% better chance for +10 and 5% better chance for +11',
                'Lucky Jewels: 5% better chance with a Jewel of Soul and a Jewel of Life',
            ],
            'out' => 'After 5 minutes the chances are as usual.',
            'commands' => 'No commands.',
        ],
        'quiz' => [
            'title' => 'Quiz',
            'excerpt' => 'Five questions in the chat. The first right answer to each of them brings 3 credits.',
            'what' => 'The game asks 5 questions on the screen. Whoever writes the right answer first wins.',
            'when' => 'By default every day at 17:00, after a notice of 2 minutes. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'You do not sign up. You can answer from anywhere in the game.',
            'play' => [
                'Read the question. You have 40 seconds, and halfway the question is shown again.',
                'Write the answer in the ordinary chat, without a command before it.',
                'Capital letters and extra spaces do not matter.',
                'You have 5 tries for each question.',
                'The next question comes after 10 seconds.',
            ],
            'reward' => 'The first right answer to each question brings 3 credits. For all 5 questions you can get up to 15 credits.',
            'out' => [
                'Answers in the party, guild or private chat do not count.',
                'After 5 wrong tries wait for the next question.',
            ],
            'commands' => 'No commands. Write the answer in the chat.',
        ],
        'common-goal' => [
            'title' => 'Common Goal',
            'excerpt' => 'The whole server kills 30,000 monsters together and gets a bonus for an hour.',
            'what' => 'One task for everybody: kill 30,000 monsters together before the day is over.',
            'when' => 'By default every day from 08:00 until midnight. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'You do not sign up. Play as usual.',
            'play' => [
                'Kill monsters wherever you like.',
                'Follow the messages at 25, 50 and 75 percent.',
                'Help to reach the goal before midnight.',
            ],
            'reward' => [
                'When the goal is reached, everybody gets a bonus for 60 minutes.',
                '25% more experience',
                '10% better chance of items from monsters',
            ],
            'out' => 'Nothing. If the goal is not reached by midnight, there is no bonus.',
            'commands' => 'No commands.',
        ],
        'find-event' => [
            'title' => 'Find Event',
            'excerpt' => 'An NPC hides on one of eight maps. Whoever talks to him first gets 10 credits.',
            'what' => 'An NPC called Find Event hides in a random place. The first one to find him wins.',
            'when' => 'By default every day at 18:00 a countdown of 5 minutes begins. Then you have 10 minutes to search. See the exact time on the “Events” page.',
            'who' => 'All players who can reach the map.',
            'enter' => 'You do not sign up. He can be in Lorencia, Dungeon, Devias, Noria, Lost Tower, Atlans, Tarkan or Elbeland.',
            'play' => [
                'Be ready to travel when the countdown ends.',
                'Read on which map he is.',
                'Look for an NPC who looks like a merchant.',
                'Go close and talk to him.',
            ],
            'reward' => 'The first player who talks to him gets 10 credits.',
            'out' => 'If nobody finds him in 10 minutes, he goes away and there is no prize.',
            'commands' => 'No commands.',
        ],
        'drop-event' => [
            'title' => 'Drop Event',
            'excerpt' => 'Jewels and items fall from the sky in one of the towns. Anybody can pick them up.',
            'what' => 'In one of the towns 10 to 20 items fall on the ground.',
            'when' => 'By default every day at 20:00 a countdown of 5 minutes begins. At 20:05 the items fall. See the exact time on the “Events” page.',
            'who' => 'All players.',
            'enter' => 'You do not sign up. The game says in which town it is: Lorencia, Devias, Noria or Elbeland.',
            'play' => [
                'Go to the town while the countdown runs.',
                'Wait near the place where players arrive.',
                'Free some space in your inventory.',
                'Pick up what you can. The items belong to whoever is faster.',
            ],
            'reward' => [
                'Jewels of Bless, Soul, Life, Chaos or Creation',
                'Weapons and a shield, for example Legendary Sword, Legendary Staff and Bluewing Crossbow',
                'Parts of the Dragon, Legendary and Guardian sets',
                'The items can be up to +11. 20% of them are excellent, and 5% have all excellent options.',
            ],
            'out' => 'Nothing. When the items are picked up, it is over.',
            'commands' => 'No commands.',
        ],
        'pk-tournament' => [
            'title' => 'PK Tournament',
            'excerpt' => 'Duels one against one in the Arena. The entry costs 300 credits and the winner takes half of the prize.',
            'what' => 'A tournament in pairs. The loser goes out and the winner goes on, until one is left.',
            'when' => 'By default every day at 21:00 the sign-up begins. It lasts 10 minutes. See the exact time on the “Events” page.',
            'who' => [
                'Players from level 150 up',
                'At least 4 and at most 32 players',
                'One player from one address',
            ],
            'enter' => [
                'Write /pkjoin while the sign-up is open.',
                'The entry is 300 credits.',
                'You can leave the list with /pkleave before the start. Then you get the credits back.',
            ],
            'play' => [
                'The server makes the pairs by chance.',
                'Before your fight the server calls you. You have 20 seconds to answer.',
                'In the Arena you have 5 seconds to get ready.',
                'A fight lasts up to 90 seconds. Kill your opponent.',
                'When the time is up, the one with the greater share of life wins.',
            ],
            'reward' => [
                'The first gets 50% of all entries.',
                'The second gets 20%.',
                'The other two in the semi-finals get 5% each.',
                'If the tournament is called off, the entries are given back.',
            ],
            'out' => [
                'A lost fight',
                'More than 5 seconds outside the place of the fight',
                'If you are not there when you are called',
            ],
            'commands' => [
                '/pkjoin – signs you up',
                '/pkleave – takes you off the list',
            ],
        ],
        'bounty' => [
            'title' => 'Bounty',
            'excerpt' => 'One player is the target for 10 minutes. The target wins 20 credits by surviving, otherwise the killer wins them.',
            'what' => 'The server chooses one player who agrees to be the target. All the others hunt that player.',
            'when' => 'By default every day at 18:30. The server looks for a target for up to 5 minutes, and the hunt lasts 10. See the exact time on the “Events” page.',
            'who' => [
                'The target must be level 150 or more.',
                'At least 5 players must be in the game.',
                'All the others can hunt.',
            ],
            'enter' => [
                'You do not sign up. The server asks players by chance.',
                'If it asks you, answer with /bounty yes or /bounty no within 30 seconds.',
            ],
            'play' => [
                'If you are the target, stay alive for 10 minutes.',
                'Do not hide. After 60 seconds in a safe place in total you lose.',
                'If you hunt, read where the target is. The place is announced every 60 seconds.',
                'Kill the target. This does not make you a murderer.',
            ],
            'reward' => [
                'If the target is alive after 10 minutes, the target gets 20 credits.',
                'If not, the killer gets 20 credits.',
                'A killer from the same address as the target gets nothing.',
            ],
            'out' => [
                'The death of the target ends the hunt.',
                'Too long in a safe place ends it too.',
            ],
            'commands' => [
                '/bounty yes – you agree to be the target',
                '/bounty no – you refuse',
            ],
        ],
        'sky-event' => [
            'title' => 'Sky Event',
            'excerpt' => 'Five minutes in Icarus. Whoever kills the most monsters gets an excellent item +11.',
            'what' => 'A short battle against monsters in the sky of Icarus. The one with the most kills wins.',
            'when' => 'By default every day at 19:00 the sign-up begins. It lasts 5 minutes, and so does the battle. See the exact time on the “Events” page.',
            'who' => [
                'Players from level 200 up. There are 10 places.',
                'You need wings or a mount that flies.',
                'The entry is free.',
            ],
            'enter' => 'Write /sky while the sign-up is open. When it is over, the server takes you to Icarus.',
            'play' => [
                'Close all windows before the start. If you are busy, you are not taken.',
                'You have 10 seconds to get ready.',
                'Kill as many monsters as you can: Mega Crust, Alquamos and Phantom Knight.',
                'A killed monster comes back after 10 seconds.',
            ],
            'reward' => [
                'The one with the most kills gets one item +11 with luck and all excellent options.',
                'This event gives no credits.',
                'The monsters here leave nothing.',
            ],
            'out' => [
                'Death. You lose nothing and go back to where you were.',
                'Leaving Icarus or the game.',
            ],
            'commands' => [
                '/sky – signs you up',
                '/sky off – takes you off the list',
            ],
        ],
        'infection' => [
            'title' => 'Infection',
            'excerpt' => 'One player is infected and passes it on with a touch. Everybody who stays healthy for 5 minutes gets 10 credits.',
            'what' => 'A game of running away in the Arena. Blows do no damage here, but the infected pass the infection on.',
            'when' => 'By default every day at 19:30 the sign-up begins. It lasts 5 minutes, and so does the game. See the exact time on the “Events” page.',
            'who' => 'Players from level 50 up. At least 4 are needed and there are 30 places.',
            'enter' => 'Write /infection while the sign-up is open. When it is over, the server takes you to the Arena.',
            'play' => [
                'Close all windows before the start. If you are busy, you are not taken.',
                'After 15 seconds one player is infected and looks like a monster.',
                'If you are healthy, run away. The infected must hit you from up to 2 cells away.',
                'If you are infected, chase the others.',
                'Do not leave the place. More than 5 seconds outside infects you too.',
            ],
            'reward' => 'Everybody who is healthy at the end gets 10 credits.',
            'out' => [
                'An infected player gets no prize, but plays on.',
                'Leaving the Arena or the game.',
            ],
            'commands' => [
                '/infection – signs you up',
                '/infection off – takes you off the list',
            ],
        ],
        'world-boss' => [
            'title' => 'World Boss',
            'excerpt' => 'A boss with 3,000,000 life comes to a random map. The whole server fights him and shares 100 credits.',
            'what' => 'One boss with 3,000,000 life. Everybody fights him together and the reward is shared by damage. He looks like Zaikan.',
            'when' => 'By default every day at 20:30 a countdown of 5 minutes begins. The boss comes at 20:35 and stays for up to 30 minutes. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'You do not sign up. The game says which map it is: Lorencia, Devias, Noria, Atlans or Tarkan.',
            'play' => [
                'Wait for the message with the map and go there.',
                'Look for the boss outside the town.',
                'Do as much damage as you can. It counts to the end.',
                'Stay in the game until he falls.',
            ],
            'reward' => [
                '100 credits are shared by damage.',
                'You need at least 5,000 damage. Then you get at least 2 credits.',
                'The player with the most damage also gets a Box of Kundun +5.',
                'If the boss is not killed in time, nobody gets anything.',
            ],
            'out' => [
                'Death does not put you out.',
                'If you are not in the game when he falls, you get nothing.',
            ],
            'commands' => 'No commands.',
        ],
        'last-survivor' => [
            'title' => 'Last Survivor',
            'excerpt' => 'Everybody against everybody in the Arena, on ground that gets smaller. The last one alive gets 20 credits.',
            'what' => 'A battle where everybody is your enemy. The ground gets smaller every minute.',
            'when' => 'By default every day at 21:30 the sign-up begins. It lasts 5 minutes. The battle lasts up to 10. See the exact time on the “Events” page.',
            'who' => 'Players from level 150 up. At least 3 are needed and there are 30 places.',
            'enter' => 'Write /survivor while the sign-up is open. When it is over, the server takes you to the Arena.',
            'play' => [
                'Close all windows before the start. If you are busy, you are not taken.',
                'You have 15 seconds to get ready.',
                'Then everybody can hit everybody.',
                'Every 60 seconds the ground gets smaller. Stay close to the middle.',
                'Outside you lose 5% of your life each second, and later even more.',
            ],
            'reward' => [
                'The last one alive gets 20 credits.',
                'When the time is up and several are alive, the one with the most kills wins.',
            ],
            'out' => [
                'Death. You lose nothing and go back to where you were.',
                'Leaving the Arena or the game.',
            ],
            'commands' => [
                '/survivor – signs you up',
                '/survivor off – takes you off the list',
            ],
        ],
        'race-event' => [
            'title' => 'Race Event',
            'excerpt' => 'Three laps through Lorencia. The first one at the finish gets 20 credits.',
            'what' => 'A race along a track in Lorencia. You run 3 laps through checkpoints.',
            'when' => 'By default every day at 22:00 a countdown of 5 minutes begins. The race lasts up to 10. See the exact time on the “Events” page.',
            'who' => 'All players. At least 2 are needed. Wings, boots and mounts are allowed.',
            'enter' => 'There is no command. Go to the start in Lorencia, near 126,75, and wait there until the countdown ends.',
            'play' => [
                'Wait at the start. Do not run before the signal.',
                'After the signal run to the next checkpoint.',
                'Do not miss a checkpoint.',
                'Run 3 laps and cross the finish.',
            ],
            'reward' => 'The first one at the finish gets 20 credits.',
            'out' => [
                'A false start',
                'Teleport or warp during the race',
                'The racers cannot be hit, so nobody can stop you with blows.',
            ],
            'commands' => 'No commands. It is enough to stand at the start.',
        ],
        'town-defence' => [
            'title' => 'Town Defence',
            'excerpt' => 'Six waves of monsters attack Lorencia. If you stop them, everybody gets a bonus for 30 minutes.',
            'what' => 'Monsters attack Lorencia in six waves. All players defend it together.',
            'when' => 'By default every day at 22:30 a countdown of 5 minutes begins. Then you have 20 minutes. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'You do not sign up. Go to Lorencia.',
            'play' => [
                'Wave 1: 20 Hell Hounds',
                'Wave 2: 20 Dark Knights',
                'Wave 3: 20 Death Cows and 5 Devils',
                'Wave 4: 20 Balrogs',
                'Wave 5: 15 Bloody Wolves and 3 Hydras',
                'Wave 6: 10 Tantalloses and 2 Zaikans. Between two waves there are 10 seconds.',
            ],
            'reward' => [
                'If all waves are beaten in time, the whole server gets a bonus for 30 minutes.',
                '50% more experience',
                '10% better chance of items from monsters',
                'This event gives no credits.',
            ],
            'out' => 'Death does not put you out. If the time runs out, there is no bonus.',
            'commands' => 'No commands.',
        ],
        'king-of-the-hill' => [
            'title' => 'King of the Hill',
            'excerpt' => 'Guilds fight for one place in the Arena. The winners get 10 credits each.',
            'what' => 'There is one place in the Arena. Your guild gets a point for every second in which it holds the place alone.',
            'when' => 'By default every day at 23:00 a countdown of 5 minutes begins. The battle lasts 15. See the exact time on the “Events” page.',
            'who' => 'Players with a guild. At least 2 guilds must have points.',
            'enter' => 'You do not sign up. Go to the Arena. The warp needs level 50. The place is around 45,80, up to 4 cells from it.',
            'play' => [
                'Stand on the place together with your guild.',
                'Drive the other guilds away. While two guilds are there, nobody gets points.',
                'Hold the place for at least 60 seconds yourself, so that you get a prize.',
                'Fights around the place do not make you a murderer.',
            ],
            'reward' => 'The guild with the most points wins. Each of its members who was on the place for at least 60 seconds gets 10 credits.',
            'out' => 'Death does not put you out. Come back and fight on.',
            'commands' => 'No commands.',
        ],
        'golden-archer' => [
            'title' => 'Golden Archer',
            'excerpt' => 'An NPC in Lorencia and in Devias who pays 3,000 Zen for each Rena.',
            'what' => 'The Golden Archer collects Renas. All monsters can drop them, but rarely.',
            'when' => 'At any time.',
            'who' => 'All players.',
            'enter' => 'Go to him in Lorencia (134,128) or in Devias (226,66).',
            'play' => [
                'Kill monsters and pick up the Renas.',
                'Take them to the Golden Archer.',
                'Hand them in one by one in his window.',
            ],
            'reward' => 'You get 3,000 Zen for each Rena.',
            'out' => 'Nothing. Come back whenever you like.',
            'commands' => 'No commands.',
        ],
        'battle-soccer' => [
            'title' => 'Battle Soccer',
            'excerpt' => 'A football match between two guilds in the Arena. 100 points win.',
            'what' => 'Two guilds play with a ball on the field in the Arena. Goals and kills give points.',
            'when' => 'At any time, when two guilds agree. Only one match can be played at a time.',
            'who' => 'Two guilds whose masters are in the game.',
            'enter' => [
                'One guild master writes /battlesoccer and the name of the other guild.',
                'The other master has 60 seconds to agree.',
                'The match begins after 10 seconds. The server takes the two masters and the guild members in their parties to the field.',
                'The other members go to the Arena themselves.',
            ],
            'play' => [
                'Hit the ball to move it.',
                "Send it into the other team's goal. A goal gives 20 points.",
                'A killed enemy gives 1 point, and the enemy guild master gives 2.',
            ],
            'reward' => 'The first guild with 100 points wins. The match adds points to the score of the guild.',
            'out' => 'A guild master can give the match up with /warend. It ends after 10 seconds.',
            'commands' => [
                '/battlesoccer GuildName – challenges a guild',
                '/warend – gives the match up',
            ],
        ],
        'boxes' => [
            'title' => 'Boxes that monsters drop',
            'excerpt' => 'Which boxes there are, where they fall and what can be inside.',
            'what' => 'Monsters sometimes leave boxes. You throw the box on the ground and it turns into an item or Zen.',
            'when' => 'At any time. They fall all year round.',
            'who' => 'All players.',
            'enter' => [
                'Star of Christmas: falls in Devias',
                'Firecracker and Heart of Love: fall from monsters of level 17 up',
                'Silver Medal: falls in Dungeon and Devias',
                'Gold Medal: falls in Lost Tower, Atlans and Tarkan',
                'Box of Heaven: can fall everywhere',
                'Box of Luck and Box of Kundun +1 to +5: from the golden monsters of the invasions',
            ],
            'play' => [
                'Pick up the box.',
                'Go to a quiet place, so that nobody is in your way.',
                'Throw the box from your inventory on the ground.',
                'Pick up what falls out of it.',
            ],
            'reward' => [
                'Box of Luck: 50% an item or a jewel, otherwise 10,000 Zen',
                'Silver Medal: 50% an item, otherwise 100,000 Zen',
                'Gold Medal: 50% a better item, otherwise 100,000 Zen',
                'Heart of Love: 20% a jewel, 30% an item from +7 to +9, otherwise Zen',
                'Box of Kundun: 20% an excellent item. Otherwise 50,000 Zen for +1, 100,000 for +2, 150,000 for +3, 200,000 for +4 and 250,000 for +5.',
            ],
            'out' => 'Nothing. But an item on the ground is kept for you for only 10 seconds, and after 60 seconds it is gone.',
            'commands' => 'No commands.',
        ],
    ],
];
