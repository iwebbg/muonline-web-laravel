<?php

/**
 * English guides to the basics of the Interweb Season 6 server, read by InterwebEventGuideSeeder.
 *
 * Every number was taken from the settings that the game server ships with.
 * The Bulgarian file has the same keys and sections in the same order.
 */

return [
    'season-6-getting-started' => [
        'title' => 'Getting started',
        'excerpt' => 'From the registration to your first levels: where to begin, whom to talk to and what to do first.',
        'sections' => [
            [
                'heading' => 'BEFORE YOU PLAY',
                'content' => [
                    'Register on this website. You enter the game with the same account name and password.',
                    'At the registration you choose a personal code. Write it down. The game asks for it when you delete a character or leave a guild.',
                    'You find the ways to play on the “Downloads” page and on the home page.',
                ],
            ],
            [
                'heading' => 'YOUR FIRST CHARACTER',
                'content' => [
                    'Dark Wizard, Dark Knight, Fairy Elf and Summoner are open to everybody.',
                    'Rage Fighter, Magic Gladiator and Dark Lord need a stronger character in the same account. See the guide about the classes.',
                    'The elf begins in Noria, the Summoner in Elbeland and the others in Lorencia.',
                    'You begin with 0 Zen. Monsters leave Zen and items.',
                ],
            ],
            [
                'heading' => 'YOUR FIRST LEVELS',
                'content' => [
                    'Go out of the town and kill the weakest monsters.',
                    'Talk to the Elf Soldier in the town. Up to level 220 you get more damage and defense for 60 minutes. You can ask again.',
                    'The Elf Soldier also gives quests. You can do them again and again.',
                    'Put points into your stats after each level. With /addstr, /addagi, /addvit and /addene you add many at once from level 50 up.',
                    'Turn on MU Helper if you want your character to fight by itself.',
                    'Play in a party. Together you get more experience.',
                ],
            ],
            [
                'heading' => 'QUESTS AGAINST MONSTERS',
                'content' => [
                    'Berdysh Guard in Lorencia gives a row of 15 quests. The next one comes after the last.',
                    'The first ones are: 50 Spiders for a Box of Kundun +1, 100 Bull Fighters for 3 Boxes of Kundun +2, 150 Skeleton Warriors for 5 Boxes of Kundun +3.',
                    'The kills of your party count too.',
                    '/questinfo shows how far you are.',
                ],
            ],
            [
                'heading' => 'WHERE TO GO',
                'content' => [
                    'Use the warp list in the game, or write /move and the name of the map.',
                    'Level 10: Lorencia, Noria, Elbeland. Level 20: Devias. Level 30: Dungeon and Vulcanus. Level 50: Lost Tower and Arena.',
                    'Level 70: Atlans. Level 140: Tarkan. Level 150: Aida. Level 160: Kanturu Ruins. Level 170: Icarus and Karutan.',
                    'Level 230: Kanturu Relics. Level 280: Raklion. Level 400: Swamp of Calmness.',
                    'Magic Gladiator, Dark Lord and Rage Fighter need only two thirds of these levels, but always 400 for Swamp of Calmness.',
                    'A warp costs from 2,000 to 15,000 Zen. For Icarus you need wings or a mount that flies.',
                ],
            ],
            [
                'heading' => 'USEFUL PLACES',
                'content' => [
                    'Vault Keeper Baz keeps your items in Lorencia, Devias, Noria and Elbeland. The vault is shared by all characters of the account.',
                    'From level 6 up you can open your own store and sell for Zen.',
                    'The Chaos Goblin with the Chaos Machine stands in Noria (180,103).',
                ],
            ],
        ],
    ],
    'season-6-classes' => [
        'title' => 'The seven classes',
        'excerpt' => 'Who the seven classes are, what each one needs, where it begins and what it becomes.',
        'sections' => [
            [
                'heading' => 'OPEN TO EVERYBODY',
                'content' => [
                    'Dark Wizard fights with magic from a distance. Begins in Lorencia. 5 points per level.',
                    'Dark Knight fights with a sword from close by. Begins in Lorencia. 5 points per level.',
                    'Fairy Elf shoots with a bow and helps the party. Begins in Noria. 5 points per level.',
                    'Summoner fights with curses and magic. Begins in Elbeland. 5 points per level.',
                ],
            ],
            [
                'heading' => 'NEED A STRONGER CHARACTER IN THE SAME ACCOUNT',
                'content' => [
                    'Rage Fighter: a character of level 150. Fights with bare hands. 7 points per level.',
                    'Magic Gladiator: a character of level 220. Uses both sword and magic. 7 points per level.',
                    'Dark Lord: a character of level 250. Has a fifth stat, Command. 7 points per level.',
                    'All three begin in Lorencia. They enter the maps and some events at a lower level than the others.',
                ],
            ],
            [
                'heading' => 'WHAT THEY BECOME',
                'content' => [
                    'Dark Wizard → Soul Master → Grand Master',
                    'Dark Knight → Blade Knight → Blade Master',
                    'Fairy Elf → Muse Elf → High Elf',
                    'Summoner → Bloody Summoner → Dimension Master',
                    'Magic Gladiator → Duel Master',
                    'Dark Lord → Lord Emperor',
                    'Rage Fighter → Fist Master',
                ],
            ],
            [
                'heading' => 'GOOD TO KNOW',
                'content' => [
                    'One stat can have up to 65,535 points.',
                    'From level 300 up a character cannot be deleted.',
                    'How to become the next class is in the guide about the class quests.',
                ],
            ],
        ],
    ],
    'season-6-rates' => [
        'title' => 'Experience and drop',
        'excerpt' => 'The experience is 500x and 60% of the monsters leave an item. How a party, VIP and the events change that.',
        'sections' => [
            [
                'heading' => 'EXPERIENCE',
                'content' => [
                    'The experience from monsters is 500x. For master levels it is also 500x.',
                    'The quests of the Elf Soldier give exactly the experience they show.',
                ],
            ],
            [
                'heading' => 'EXPERIENCE IN A PARTY',
                'content' => [
                    'The party shares more experience than one player would get: 120% for 2 players, 150% for 3, 170% for 4 and 190% for 5.',
                    'With a wizard, a knight and an elf together it is even more: 200% for 3 players, 230% for 4 and 260% for 5.',
                    'Stay close to each other.',
                ],
            ],
            [
                'heading' => 'ITEMS FROM MONSTERS',
                'content' => [
                    '60% of the killed monsters leave an ordinary item. Zen falls only when no item does.',
                    'Jewels are rare: about 1 in 1,000 monsters leaves one.',
                    'Excellent items are very rare: about 1 in 10,000.',
                    'An item on the ground is yours alone for 10 seconds. After that anybody can take it. After 60 seconds it is gone.',
                ],
            ],
            [
                'heading' => 'HOW TO GET MORE',
                'content' => [
                    'Happy Hour: 50% more experience and 10% more items',
                    'Common Goal: 25% more experience and 10% more items',
                    'Town Defence: 50% more experience and 10% more items',
                    'Party Bonus: 10% more experience in a party',
                    'VIP: from 20% to 60% more experience',
                ],
            ],
        ],
    ],
    'season-6-resets' => [
        'title' => 'Resets and grand resets',
        'excerpt' => 'What you need for a reset, what it costs, how many points it gives and what comes after 40 resets.',
        'sections' => [
            [
                'heading' => 'RESET',
                'content' => [
                    'You need level 400 and 10,000,000 Zen.',
                    'Take off everything you wear.',
                    'Write /reset in the chat.',
                    'You begin again from a low level.',
                    'Your stats go back to those of a new character, and you get new free points.',
                    'You also get 20 credits.',
                ],
            ],
            [
                'heading' => 'HOW MANY POINTS',
                'content' => [
                    'You get 1,500 points for each reset you have: 1,500 after the first, 3,000 after the second, 15,000 after the tenth.',
                    'You get 5,000 more for each grand reset.',
                    'Points from class quests go away together with the stats.',
                ],
            ],
            [
                'heading' => 'GRAND RESET',
                'content' => [
                    'You can have at most 40 resets. Then comes the grand reset.',
                    'You need 40 resets, level 400 and 100,000,000 Zen.',
                    'Write /grandreset in the chat.',
                    'It takes the 40 resets, and you begin again from a low level.',
                    'You get 5,000 points for each grand reset you have, and 1,000 credits.',
                ],
            ],
            [
                'heading' => 'GOOD TO KNOW',
                'content' => [
                    'One stat can have up to 65,535 points.',
                    'The fastest way to use many points is with the chat commands, up to 1,000 at once.',
                    'Your class stays as it is.',
                ],
            ],
        ],
    ],
    'season-6-master-level' => [
        'title' => 'Master level and skill tree',
        'excerpt' => 'What you need to gain master levels, which monsters give them and how to use the points.',
        'sections' => [
            [
                'heading' => 'WHAT YOU NEED',
                'content' => [
                    'The third class of your character',
                    'Level 400',
                ],
            ],
            [
                'heading' => 'HOW TO GAIN MASTER LEVELS',
                'content' => [
                    'Kill monsters of level 95 or more. Weaker ones give no master experience.',
                    'The master experience is 500x.',
                    'There are 200 master levels.',
                    'Each one gives 1 point for the master skill tree.',
                    'Death costs a part of the experience.',
                ],
            ],
            [
                'heading' => 'THE SKILL TREE',
                'content' => [
                    'The skills are in rows. For a skill in the next row you need at least 10 points in a skill of the row before it, in the same part of the tree.',
                    'Some skills also need another skill first. The game shows which one.',
                    'Think before you put the points.',
                ],
            ],
            [
                'heading' => 'WHAT IT OPENS',
                'content' => [
                    'The last levels of Devil Square, Blood Castle, Chaos Castle and Illusion Temple are only for master characters.',
                ],
            ],
        ],
    ],
    'season-6-class-quests' => [
        'title' => 'Quests for the second and third class',
        'excerpt' => 'Every step to the next class: who gives the quest, from which level, for how much Zen and what to bring.',
        'sections' => [
            [
                'heading' => 'THE SHORT WAY TO THE SECOND CLASS',
                'content' => 'From level 150 up write /evo. It costs 100,000 Zen and you become the second class at once. The first two quests then count as done.',
            ],
            [
                'heading' => 'SECOND CLASS WITH QUESTS',
                'content' => [
                    'They are for Dark Wizard, Dark Knight, Fairy Elf and Summoner. Talk to Sevina the Priestess in Devias (183,32).',
                    'Scroll of the Emperor: level 150, 1,000,000 Zen. The scroll falls from monsters of level 45–60. You get 10 points.',
                    'Three Treasures of Mu: level 150, 2,000,000 Zen. The item falls from monsters of level 62–76: Soul Shard of Wizard for the wizard, Broken Sword for the knight, Tear of Elf for the elf and Abyssal Eye for the Summoner. You get 10 points and the second class.',
                ],
            ],
            [
                'heading' => 'QUESTS OF THE SECOND CLASS',
                'content' => [
                    'Marlon gives them. He moves every 15 minutes between Devias (198,47), Lorencia (137,87), Noria (169,89) and Atlans (17,25).',
                    'Hero Status: level 220, 3,000,000 Zen. The item falls from monsters of level 72–108. You get 1 more point for each level above 220.',
                    'Secret of the Dark Stone, only for knights: level 220, 2,000,000 Zen. The stone falls from monsters of level 78–108. You learn to combine skills in a combo.',
                ],
            ],
            [
                'heading' => 'THIRD CLASS',
                'content' => [
                    'All seven classes do these three quests. Talk to Priest Devin in Crywolf (228,48).',
                    'Certificate of Strength: level 380, 5,000,000 Zen. Bring an item from a Death Beam Knight, one from a Hell Maine and one from a Dark Phoenix. You get 20 points.',
                    'Barracks of Balgass: level 400, 7,000,000 Zen. Kill 20 Balrams, 20 Death Spirits and 20 Sorams. The Werewolf in Crywolf (62,239) lets you in for 3,000,000 Zen. You get 10 points.',
                    'Darkness Zone: level 400, 10,000,000 Zen. The Gatekeeper in the Barracks (119,168) lets you in to the refuge of Balgass. Kill the Dark Elf there. You get 30 points and the third class.',
                ],
            ],
            [
                'heading' => 'GOOD TO KNOW',
                'content' => [
                    'The items of the first quests fall very rarely, about 1 in 1,000 monsters, and only while the quest is running.',
                    'You must kill the monsters yourself. What your party kills does not count.',
                ],
            ],
        ],
    ],
    'season-6-wings-chaos-machine' => [
        'title' => 'Wings and the Chaos Machine',
        'excerpt' => 'How to make first, second and third wings and how to take your items to +15.',
        'sections' => [
            [
                'heading' => 'WHERE IT IS',
                'content' => 'The Chaos Goblin stands in Noria (180,103). You need level 10. The window shows the chance and the price before you press the button.',
            ],
            [
                'heading' => 'FIRST WINGS',
                'content' => [
                    'First make a Chaos weapon. Put in an item of at least +4 with an option of at least +4 and a Jewel of Chaos. Jewels of Bless and Soul make the chance better.',
                    'You get one of three weapons by chance: Chaos Dragon Axe, Chaos Nature Bow or Chaos Lightning Staff.',
                    'Take the weapon to +4 with an option of +4 and mix it with a Jewel of Chaos. More items make the chance better.',
                    'You get one of the first wings by chance.',
                ],
            ],
            [
                'heading' => 'SECOND WINGS AND CAPES',
                'content' => [
                    "For second wings mix first wings with a Loch's Feather and a Jewel of Chaos. It costs 5,000,000 Zen. Excellent items of +4 or more make the chance better, up to 90%.",
                    'For a cape of a Dark Lord or a Rage Fighter use a Crest of Monarch instead of the feather. Which of the two you get is by chance.',
                    'The feather and the crest fall from monsters of level 82 or more in Icarus, about 1 in 1,000.',
                ],
            ],
            [
                'heading' => 'THIRD WINGS',
                'content' => [
                    'First make a Condor Feather. Mix second wings +9 with option +4, an ancient item +7 with option +4, a Jewel of Chaos, a Jewel of Creation and a bundle of 10 Jewels of Soul. The chance is up to 60%.',
                    'Then mix the feather with a Condor Flame, an excellent item +9 with option +4, a Jewel of Chaos, a Jewel of Creation and two bundles: 10 Jewels of Bless and 10 Jewels of Soul. The chance is up to 40%.',
                    'The kind of the third wings is by chance.',
                    'The Condor Flame falls in the Barracks of Balgass, about 1 in 1,000 monsters.',
                ],
            ],
            [
                'heading' => 'FROM +10 TO +15',
                'content' => [
                    'For each step you need 1 Jewel of Chaos and as many Jewels of Bless and Soul as the step: 1 of each for +10, 6 of each for +15.',
                    'The price is 2,000,000 Zen for +10 and 2,000,000 more for each next step, up to 12,000,000 for +15.',
                    'Ordinary items: 60% for +10 and +11, 55% for +12 and +13, 50% for +14 and +15.',
                    'Excellent and ancient items: 50% for +10 and +11, 45% for +12 and +13, 40% for +14 and +15.',
                    'Items with sockets: 40% for +10 and +11, 35% for +12 and +13, 30% for +14 and +15.',
                    'Luck adds 25%.',
                    'If it fails, the item is gone. A Talisman of Chaos Assembly saves it.',
                ],
            ],
            [
                'heading' => 'OTHER MIXES',
                'content' => [
                    'Dinorant: 10 Horns of Uniria with full durability and a Jewel of Chaos, 500,000 Zen, 70%',
                    'Fruits: a Jewel of Creation and a Jewel of Chaos, 3,000,000 Zen, 90%',
                    'Tickets for Devil Square, Blood Castle and Illusion Temple: see their guides',
                    'The Pet Trainer in Lorencia makes the Dark Horse (5,000,000 Zen) and the Dark Raven (1,000,000 Zen). The chance is 60%.',
                ],
            ],
        ],
    ],
    'season-6-jewels-upgrades' => [
        'title' => 'Jewels, Harmony, sockets and ancient sets',
        'excerpt' => 'What each jewel does, what you can lose and how to make your items stronger.',
        'sections' => [
            [
                'heading' => 'THE ORDINARY JEWELS',
                'content' => [
                    'Jewel of Bless: always works, up to +6.',
                    'Jewel of Soul: 50%, and 75% for an item with luck. It works up to +9. Below +7 a failure takes one level. From +7 on it takes all levels.',
                    'Jewel of Life: adds or raises an option, 50%. A failure removes the option.',
                    'Jewel of Chaos and Jewel of Creation: for mixes in the Chaos Machine.',
                    'Jewel of Guardian: falls in the Land of Trials. It is used for the castle and for strong items.',
                    'Lahap in Devias (193,13) and in Elbeland (37,241) ties jewels into bundles, so that they take less space.',
                ],
            ],
            [
                'heading' => 'JEWEL OF HARMONY',
                'content' => [
                    'Elphis in the Refinery Tower makes it from a Gemstone, 80%. The tower is open only after a victory in Kanturu.',
                    'It gives a weapon or a part of the armor one more option, 60%. A failure costs only the jewel.',
                    'It does not work on ancient items and on items with sockets.',
                    'Refining stones raise the option: the lower one 20%, the higher one 80%. A failure takes it back to its first level.',
                    'Osbourne in Aida (78,13) makes the stones from your items.',
                    'Jerridon in Aida (86,13) removes the option.',
                    'An item with such an option cannot be traded or sold in a store.',
                ],
            ],
            [
                'heading' => 'SOCKETS',
                'content' => [
                    'Some items have sockets. In each one you can put a seed sphere with a bonus.',
                    'The Seed Master in Elbeland (46,243) makes seeds and spheres. For a seed you need an excellent item, an ancient item, and the Jewels of Harmony, Chaos and Creation.',
                    'The Seed Researcher (50,243) puts a sphere into an item for 1,000,000 Zen. This always works. He can take it out too.',
                    'Weapons take fire, ice and lightning. Armor takes water, wind and earth.',
                ],
            ],
            [
                'heading' => 'ANCIENT SETS',
                'content' => [
                    'An ancient item belongs to a set. With 2 parts of the same set the bonuses begin, and with all parts you get everything.',
                    'The winner of Chaos Castle can get an ancient item, from castle 2 on.',
                ],
            ],
        ],
    ],
    'season-6-gens' => [
        'title' => 'Gens: Duprian and Vanert',
        'excerpt' => 'How to join one of the two sides, where they fight and what reward comes every month.',
        'sections' => [
            [
                'heading' => 'HOW TO JOIN',
                'content' => [
                    'You need level 50. Leave your party first.',
                    'Duprian: talk to the steward in Lorencia (144,127).',
                    'Vanert: talk to the steward in Noria (167,100).',
                    'You begin with 10 points.',
                    'Players of different sides cannot be in one party.',
                ],
            ],
            [
                'heading' => 'THE BATTLE ZONE',
                'content' => [
                    'The fights are in Vulcanus. The warp needs level 30 and 15,000 Zen.',
                    'Only members of a side can enter.',
                    'There are no parties inside. Players of one side cannot hit each other.',
                ],
            ],
            [
                'heading' => 'POINTS',
                'content' => [
                    'You get points when you kill a player of the other side. A stronger enemy gives more.',
                    'The killed player loses a few points.',
                    'The same player gives no points from the 6th kill within an hour on.',
                    'The places are counted every 120 minutes.',
                ],
            ],
            [
                'heading' => 'MONTHLY REWARD',
                'content' => [
                    'From the 1st to the 7th day of the month go to your steward.',
                    'The best ranks get Jewelry Cases. Throw them on the ground to open them.',
                    'The reward is from 3 Old Jewelry Cases to 30 Shining Jewelry Cases.',
                ],
            ],
            [
                'heading' => 'CHAT',
                'content' => 'Write $ before your message and only your side reads it.',
            ],
        ],
    ],
    'season-6-guilds' => [
        'title' => 'Guilds and alliances',
        'excerpt' => 'How to make a guild, how many members it can have and how guilds become allies or enemies.',
        'sections' => [
            [
                'heading' => 'HOW TO MAKE A GUILD',
                'content' => [
                    'You need level 100, with the master levels counted.',
                    'Talk to the Guild Master in Devias (215,45).',
                    'Choose a name of 4 to 8 letters or digits.',
                ],
            ],
            [
                'heading' => 'MEMBERS',
                'content' => [
                    'To join you need level 6. Stand next to the guild master and send a request. The answer must come within 60 seconds.',
                    'The guild can have one member for each 10 levels of its master. A Dark Lord gets more places from Command. The most is 80.',
                    'The guild master can choose one assistant and a few battle masters.',
                    'To leave, or to send a member away, you need your personal code.',
                ],
            ],
            [
                'heading' => 'ALLIANCES AND ENEMIES',
                'content' => [
                    'Up to 7 guilds can be in one alliance. The masters of the guilds agree on it.',
                    'Two guilds can also declare each other enemies.',
                ],
            ],
            [
                'heading' => 'GUILD WAR',
                'content' => [
                    'A guild master writes /war and the name of the other guild. The other master has to agree.',
                    'The war is everywhere outside the towns.',
                    'A kill gives 1 point and the enemy guild master gives 2. 20 points win.',
                    'The war has no time limit.',
                ],
            ],
            [
                'heading' => 'CHAT',
                'content' => [
                    '@ before the message: only your guild',
                    '@@ before the message: the whole alliance',
                    '@> before the message: a notice from the guild master',
                ],
            ],
            [
                'heading' => 'WHAT A GUILD CAN PLAY',
                'content' => 'Castle Siege, King of the Hill and Battle Soccer are for guilds. Each of them has its own guide.',
            ],
        ],
    ],
    'season-6-duels-pk' => [
        'title' => 'Duels, PK and fights between players',
        'excerpt' => 'How to fight a fair duel, when you become a murderer and what it costs you.',
        'sections' => [
            [
                'heading' => 'DUEL',
                'content' => [
                    'Both players need level 30. Each one pays 30,000 Zen, and it is not given back.',
                    'Challenge another player, who has 60 seconds to agree.',
                    'The server takes you both to one of 4 rooms. It begins after 5 seconds.',
                    'The first one with 10 kills wins.',
                    'Up to 10 players can watch. They go to the room through Gatekeeper Titus in Vulcanus (122,135).',
                ],
            ],
            [
                'heading' => 'WHEN YOU BECOME A MURDERER',
                'content' => [
                    'If you kill players who have done nothing to you, step by step you become a murderer.',
                    'If somebody hits you, you can defend yourself for 60 seconds. This kill does not count.',
                    'Kills in Lost Tower, in duels, in a guild war, in the events and between the two Gens in Vulcanus do not make you a murderer.',
                ],
            ],
            [
                'heading' => 'WHAT A MURDERER LOSES',
                'content' => [
                    'No warp list and no /move',
                    'No shopping from merchants',
                    'No entry to most events',
                    'A death costs 3 to 7 times more experience',
                ],
            ],
            [
                'heading' => 'HOW TO GET CLEAN',
                'content' => [
                    'Wait. Every 180 minutes you go one step down. Each killed monster makes the time shorter.',
                    'Or write /pkclear. It needs level 100 and 100,000 Zen.',
                ],
            ],
            [
                'heading' => 'DEATH',
                'content' => 'From level 10 up a death costs 1% of the experience of your level. In the events you lose nothing.',
            ],
            [
                'heading' => 'THE STAGE IN LORENCIA',
                'content' => 'The server has a stage for fights in the middle of Lorencia, in the place of the fountain. By default it is switched off. When the team switches it on, players can fight there in the middle of the town, and the usual rules for murderers apply.',
            ],
        ],
    ],
    'season-6-mu-helper' => [
        'title' => 'MU Helper',
        'excerpt' => 'The helper fights for you while you are in the game. What it costs and when it stops.',
        'sections' => [
            [
                'heading' => 'WHAT IT DOES',
                'content' => 'MU Helper attacks monsters, uses potions and picks up items by itself. You choose how in its window.',
            ],
            [
                'heading' => 'HOW TO TURN IT ON',
                'content' => [
                    'It works from level 1.',
                    'Open its settings and choose what it does.',
                    'Go to a place with monsters and turn it on.',
                ],
            ],
            [
                'heading' => 'WHAT IT COSTS',
                'content' => [
                    'The price is taken every 5 minutes.',
                    'It is 20 Zen for each of your levels at the beginning.',
                    'The longer it runs, the dearer it gets: 50, 80, 100 and at most 120 Zen for each level. The price goes up every 200 minutes.',
                ],
            ],
            [
                'heading' => 'WHEN IT STOPS',
                'content' => [
                    'When you die',
                    'When you have no Zen',
                    'When you leave the game. It does not play without you.',
                ],
            ],
        ],
    ],
    'season-6-vip' => [
        'title' => 'VIP',
        'excerpt' => 'What the three VIP levels give and how to buy VIP with Zen in the game.',
        'sections' => [
            [
                'heading' => 'WHAT IT GIVES',
                'content' => [
                    'VIP 1: 20% more experience, 10% more items and 10% more Zen from monsters',
                    'VIP 2: 40% more experience, 20% more items and 20% more Zen',
                    'VIP 3: 60% more experience, 30% more items and 30% more Zen',
                    'The bonus for experience works for master levels too.',
                    'VIP is for the whole account.',
                ],
            ],
            [
                'heading' => 'HOW TO BUY IT',
                'content' => [
                    'Your character needs level 50.',
                    'Write /vip 1 in the chat.',
                    'It costs 50,000,000 Zen and lasts 7 days.',
                    'If you buy it again, the days are added.',
                    'By default VIP 2 and VIP 3 are not for sale in the game.',
                ],
            ],
        ],
    ],
    'season-6-cash-shop' => [
        'title' => 'Cash shop, WCoin and Goblin Points',
        'excerpt' => 'How to open the shop in the game, which coins it uses and which items not to buy for now.',
        'sections' => [
            [
                'heading' => 'HOW TO OPEN IT',
                'content' => 'Press X while you are in a safe zone, for example in a town.',
            ],
            [
                'heading' => 'THE COINS',
                'content' => [
                    'WCoin (C) and WCoin (P): for most of the items. The shop says which one you need.',
                    'Goblin Points: for some jewels, boxes and scrolls',
                    'By default you do not get Goblin Points for playing.',
                    'You can get coins for credits on this website, when the exchange is open. See the guide about it.',
                ],
            ],
            [
                'heading' => 'AFTER YOU BUY',
                'content' => [
                    'The item goes to the storage of the shop. Take it to your inventory from there.',
                    'The storage has room for 200 items.',
                    'You can also send an item to another player as a gift.',
                    'Items with a time limit go on counting also when you are out of the game.',
                ],
            ],
            [
                'heading' => 'DO NOT BUY THESE FOR NOW',
                'content' => [
                    'The tickets for Devil Square, Blood Castle and Illusion Temple from the shop do not work yet. Use the tickets from the Chaos Machine.',
                    'The tickets for the Gold Channel and for Varka do not work yet.',
                    'The Chaos Cards and the silver and gold keys do not work yet.',
                ],
            ],
        ],
    ],
    'season-6-credits-exchange' => [
        'title' => 'Credits and how to exchange them',
        'excerpt' => 'Where credits come from and how to turn them into WCoin or Goblin Points on the website.',
        'sections' => [
            [
                'heading' => 'WHERE CREDITS COME FROM',
                'content' => [
                    'From some events, for example World Boss, Quiz, Last Survivor and PK Tournament',
                    '20 credits for each reset and 1,000 for each grand reset',
                    'You see how many you have in your account on this website.',
                ],
            ],
            [
                'heading' => 'HOW TO EXCHANGE THEM',
                'content' => [
                    'Log in on the website and open your account panel.',
                    'Choose “Credits → game coins”.',
                    'Choose WCoin (C), WCoin (P) or Goblin Points and how many.',
                    'Check the rate on the page and confirm.',
                    'You can do it while you are in the game. Open the cash shop again to see the new coins.',
                ],
            ],
            [
                'heading' => 'GOOD TO KNOW',
                'content' => [
                    'The exchange goes only one way. Coins cannot become credits again.',
                    'The team sets the rates and may close the exchange. Then the page says so.',
                ],
            ],
        ],
    ],
    'season-6-marriage' => [
        'title' => 'Marriage',
        'excerpt' => 'How two characters marry, what they need and what they can do after that.',
        'sections' => [
            [
                'heading' => 'WHAT YOU NEED',
                'content' => [
                    'Both characters need level 50. Any two characters can marry.',
                    'Each one pays 1,000,000 Zen.',
                    'Each one carries a Heart of Love. It is not taken.',
                ],
            ],
            [
                'heading' => 'HOW TO MARRY',
                'content' => [
                    'Go together to Devias.',
                    'One stands at 209,16 and the other at 210,16. An elf or a Summoner stands on the second place.',
                    'One writes /marry and the name of the other.',
                    'The other writes /marryaccept within a minute.',
                ],
            ],
            [
                'heading' => 'AFTER THAT',
                'content' => [
                    '/marrytrace takes you to your partner. Both need level 200. It costs as much as the warp to that map.',
                    '/marrystatus shows if your partner is in the game.',
                    '/getmarry shows to whom you are married.',
                    '/divorce ends the marriage. It is free.',
                ],
            ],
        ],
    ],
    'season-6-commands' => [
        'title' => 'All chat commands',
        'excerpt' => 'Every command you can write in the chat, with the level it needs and its price in Zen.',
        'sections' => [
            [
                'heading' => 'STATS AND CHARACTER',
                'content' => [
                    '/addstr 100 – adds points to Strength, level 50, 100,000 Zen, up to 1,000 points at once',
                    '/addagi 100 – the same for Agility',
                    '/addvit 100 – the same for Vitality',
                    '/addene 100 – the same for Energy',
                    '/addcmd 100 – the same for Command, for a Dark Lord',
                    '/evo – makes you the second class, level 150, 100,000 Zen',
                    '/reset – reset, level 400, 10,000,000 Zen',
                    '/grandreset – grand reset, level 400 and 40 resets, 100,000,000 Zen',
                    '/resetskills – your character forgets every skill it has learned, 10,000,000 Zen. Be careful.',
                    '/pkclear – clears the murderer status, level 100, 100,000 Zen',
                    '/charinfo – shows your resets, marriage, VIP level and credits, free',
                    '/questinfo – shows your quest against monsters, free',
                ],
            ],
            [
                'heading' => 'CHAT AND TRADE',
                'content' => [
                    '/post text – a message to the whole server, level 50, 100,000 Zen',
                    '/buy text – you look for an item, level 50, 100,000 Zen',
                    '/sell text – you sell an item, level 50, 100,000 Zen',
                    '/tradeon and /tradeoff – accept or refuse requests from other players, free',
                ],
            ],
            [
                'heading' => 'TRAVEL AND VAULT',
                'content' => [
                    '/move map – takes you to a map from the warp list, for the price of the warp',
                    '/vault 1 – chooses vault 1, 2 or 3, 100,000 Zen',
                    '/clearinventory – deletes everything in your inventory except what you wear, 100,000 Zen. Nothing comes back.',
                    '/exit – leaves the game after 5 seconds, free',
                ],
            ],
            [
                'heading' => 'INFORMATION AND LOOKS',
                'content' => [
                    '/online – how many players are in the game, 100,000 Zen',
                    '/time – the time by UTC, free. The events go by the clock of the server, which can be different.',
                    '/skin number – you look like the monster with this number, 100,000 Zen',
                    '/pet number – calls the monster with this number to help you, level 50, 1,000,000 Zen',
                    '/vip 1 – buys VIP 1 for 7 days, level 50, 50,000,000 Zen',
                ],
            ],
            [
                'heading' => 'GUILDS',
                'content' => [
                    '/war GuildName – declares a guild war, free',
                    '/battlesoccer GuildName – a challenge for Battle Soccer, free',
                    '/warend – gives up the match in Battle Soccer, free',
                ],
            ],
            [
                'heading' => 'MARRIAGE',
                'content' => [
                    '/marry Name – a proposal. The marriage needs level 50 and 1,000,000 Zen from each.',
                    '/marryaccept – you agree',
                    '/marrytrace – takes you to your partner, level 200',
                    '/marrystatus and /getmarry – information about the marriage, free',
                    '/divorce – ends it, free',
                ],
            ],
            [
                'heading' => 'EVENTS',
                'content' => [
                    '/pkjoin and /pkleave – PK Tournament, the entry is 300 credits',
                    '/survivor and /survivor off – Last Survivor, free',
                    '/infection and /infection off – Infection, free',
                    '/sky and /sky off – Sky Event, free',
                    '/bounty yes and /bounty no – your answer for Bounty, free',
                ],
            ],
        ],
    ],
    'season-6-protect-account' => [
        'title' => 'How to protect your account',
        'excerpt' => 'A strong password, a secret personal code and a few simple habits that keep your items safe.',
        'sections' => [
            [
                'heading' => 'PASSWORD',
                'content' => [
                    'Use a password that you have nowhere else.',
                    'Do not give it to anybody. The team never asks for it.',
                    'Enter it only in the game and on this website.',
                ],
            ],
            [
                'heading' => 'PERSONAL CODE',
                'content' => [
                    'It has 1 to 7 letters or digits. You choose it at the registration.',
                    'The game asks for it when you delete a character, leave a guild or send a member away.',
                    'It must be different from your password. Capital and small letters are not the same.',
                    'Write it down in a safe place. You cannot change it on the website.',
                ],
            ],
            [
                'heading' => 'IN THE GAME',
                'content' => [
                    'Put a code on your vault at the Vault Keeper.',
                    'Before you accept a trade, look at the items again.',
                    'From level 300 up your character cannot be deleted.',
                ],
            ],
            [
                'heading' => 'DOWNLOADS AND E-MAIL',
                'content' => [
                    'Download the game only from this website.',
                    'Do not use cheats and foreign programs. They often steal passwords.',
                    'Keep your e-mail safe too. A new password is sent there.',
                    'If you think somebody else uses your account, change the password at once and write to the team.',
                ],
            ],
        ],
    ],
];
