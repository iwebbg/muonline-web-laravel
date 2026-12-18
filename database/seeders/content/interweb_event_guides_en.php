<?php

/**
 * English text of the Interweb event guides, read by InterwebEventGuideSeeder.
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

The times below are the default ones and follow the server clock. Always check the exact time on the “Events” page of this website.

EVERY DAY AT A FIXED TIME
• 08:00 – Common Goal, until midnight
• 10:00 – Lucky Mixes (better chance in the Chaos Machine), 5 minutes
• 12:00 – Party Bonus (more experience in a party), 30 minutes
• 15:00 – Lucky Jewels (better chance for jewels), 5 minutes
• 17:00 – Quiz
• 18:00 – Find Event
• 18:30 – Bounty
• 19:00 – Sky Event
• 19:30 – Infection
• 20:00 – Drop Event
• 20:30 – World Boss
• 21:00 – Happy Hour, and also at 19:00 on Sunday and Monday
• 21:30 – Last Survivor
• 22:00 – Race Event
• 22:30 – Town Defence
• 23:00 – King of the Hill

ALL DAY LONG
• Blood Castle – every hour at :30
• Devil Square – once an hour, the game tells you when it opens
• Red Dragon – every 30 minutes
• Zaikan and Death King – every hour on the hour
• Golden Monsters – every 60 minutes
• Golden Archer – an NPC in Lorencia
• Battle Soccer – whenever two guilds agree to play
• Event boxes – dropped by ordinary monsters

COMMANDS
• /survivor – enters you for Last Survivor during the countdown
• /survivor off – takes the entry back
• /infection – enters you for Infection during the countdown
• /infection off – takes the entry back
• /bounty yes – you agree to be the target when the server picks you
• /bounty no – you refuse to be the target
• /battlesoccer GuildName – a guild master challenges another guild to a match
• /warend – a guild master gives up the match of their own guild

The other events have no command. You enter through an NPC, with a ticket, or simply by going to the place. The guide of each event tells you how.

CREDITS
Some events give credits. They are added to your account on this website.
TEXT,
    ],
    'guides' => [
        'world-boss' => [
            'title' => 'World Boss',
            'excerpt' => 'One boss with huge life appears on a random map. The whole server fights it and shares 100 credits.',
            'what' => 'One boss with 3,000,000 life appears on a random map. Everybody fights it together and the reward is shared by damage.',
            'when' => 'By default a 5 minute countdown starts every day at 20:30 and the boss appears at 20:35. It stays for 30 minutes at most. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'There is no sign-up. The game announces the map: Lorencia, Devias, Noria, Atlans or Tarkan. The exact place is not told, you have to find it. The boss is outside the town.',
            'play' => [
                'Wait for the message with the map and go there.',
                'Find the boss. It stands on open ground outside the town.',
                'Hit it as much as you can. Your damage counts until the end.',
                'Watch the messages: the game tells you when 75, 50 and 25 percent of its life are left.',
                'Stay in the game until the boss falls.',
            ],
            'reward' => [
                '100 credits are shared between the players by damage.',
                'You need at least 5000 damage for a reward. You then get at least 2 credits.',
                'The player with the most damage also gets a Box of Kundun +5. It falls at their feet and is reserved for them.',
                'If the boss is not killed in time, it leaves and there are no rewards.',
            ],
            'out' => [
                'Death does not put you out. Your damage is kept if you die, change the map or log in again.',
                'If you are not in the game when the boss falls, you get nothing.',
                'Poison does not work on the boss.',
            ],
            'commands' => 'No commands. Just go to the announced map.',
        ],
        'last-survivor' => [
            'title' => 'Last Survivor',
            'excerpt' => 'Everyone against everyone in the Stadium, in an area that shrinks. The last one alive wins 20 credits.',
            'what' => 'A fight of everyone against everyone in the Stadium. The area gets smaller every minute until one player is left.',
            'when' => 'By default sign-up opens every day at 21:30 and lasts 5 minutes. The fight takes 10 minutes at most. See the exact time on the “Events” page.',
            'who' => 'Players from level 150 to 400. At least 3 players are needed and there are 30 places.',
            'enter' => 'Type /survivor in the chat during the countdown. When it ends, the server moves you to the arena.',
            'play' => [
                'Sign up with /survivor.',
                'Before the start close every NPC window and do not enter another event. Otherwise you will not be moved.',
                'In the arena you have 15 seconds to get ready.',
                'After that everybody can hit everybody. Your party does not protect you.',
                'Watch the messages: they tell you the centre and the size of the area. The client does not draw it.',
                'Stay inside. Outside the area you lose 5 percent of your life every second, and more after each time it shrinks.',
            ],
            'reward' => [
                'The last one alive wins 20 credits.',
                'If the time runs out, the player with the most kills wins.',
                'If nobody has a kill, there is no winner.',
            ],
            'out' => [
                'Death. It costs you no items, Zen or experience, and nobody becomes a murderer.',
                'Leaving the map or the game.',
                'Afterwards you return to where you were before the event.',
            ],
            'commands' => [
                '/survivor – signs you up.',
                '/survivor off – takes the sign-up back. It works only during the countdown.',
            ],
        ],
        'infection' => [
            'title' => 'Infection',
            'excerpt' => 'One player is infected and chases the rest. Stay healthy to the end and take 10 credits.',
            'what' => 'A game of tag in the Stadium. One random player is infected and looks like a monster. Whoever they hit becomes infected too. Hits take no life, so a strong hero has no advantage.',
            'when' => 'By default sign-up opens every day at 19:30 and lasts 5 minutes. The game takes 5 minutes at most. See the exact time on the “Events” page.',
            'who' => 'Players from level 50 to 400. At least 4 players are needed and there are 30 places.',
            'enter' => 'Type /infection in the chat during the countdown. When it ends, the server moves you to the arena.',
            'play' => [
                'Sign up with /infection.',
                'Before the start close every NPC window and do not enter another event.',
                'In the arena you have 15 seconds. Then one random player is infected.',
                'If you are healthy, run. An infected player has to hit you from 2 cells away at most.',
                'If you are infected, hit the healthy ones. Any weapon or spell works.',
                'Do not leave the arena. A healthy player who stays outside for more than 5 seconds is infected.',
            ],
            'reward' => [
                'Everybody who is healthy when the time runs out wins 10 credits.',
                'If only one healthy player is left before that, that player wins.',
            ],
            'out' => [
                'Leaving the map or the game.',
                'Infection does not put you out: you keep playing, but now you chase the others.',
                'The Wizard\'s Teleport does not work here.',
            ],
            'commands' => [
                '/infection – signs you up.',
                '/infection off – takes the sign-up back. It works only during the countdown.',
            ],
        ],
        'king-of-the-hill' => [
            'title' => 'King of the Hill',
            'excerpt' => 'Guilds fight for the hill in the Stadium. Every second in which it is yours alone gives a point.',
            'what' => 'A fight between guilds for one place in the Stadium – the hill. The guild that holds it longest wins.',
            'when' => 'By default a 5 minute countdown starts every day at 23:00. The fight lasts 15 minutes. See the exact time on the “Events” page.',
            'who' => 'Players who are in a guild. There is no level limit.',
            'enter' => 'There is no sign-up and nobody moves you. Go to the Stadium yourself. The hill is a square around 45,80 and reaches 4 cells from there.',
            'play' => [
                'Gather your guild in the Stadium before the countdown ends.',
                'Stand on the hill.',
                'The guild gets a point for each second in which only its own living players are on the hill.',
                'Drive the other guilds away. While two guilds are on the hill, nobody gets points.',
                'Every minute the game announces the score of the best three guilds.',
            ],
            'reward' => [
                'The guild with the most points wins. In a draw the one that had them first wins.',
                'Each member who stood on the hill for at least 60 seconds gets 10 credits. They must still be in the guild and in the game.',
                'At least two guilds must have points. Otherwise there is no winner.',
            ],
            'out' => [
                'The dead and players without a guild do not count.',
                'If you die, you can go back to the hill.',
                'Within 10 cells of the hill killing a player of another guild does not make you a murderer. Further away the usual rules apply.',
            ],
            'commands' => 'No commands. Go to the Stadium.',
        ],
        'town-defence' => [
            'title' => 'Town Defence',
            'excerpt' => 'Six waves of monsters attack Lorencia. If we stop them, the whole server gets a bonus.',
            'what' => 'Monsters attack Lorencia in six waves. Everybody defends the town together and everybody gets the reward.',
            'when' => 'By default a 5 minute countdown starts every day at 22:30. Then there are 20 minutes for all the waves. See the exact time on the “Events” page.',
            'who' => 'All players. The monsters are level 40 to 94, so new heroes should be careful near the town.',
            'enter' => 'There is no sign-up. Go to Lorencia and stand just outside the safe zone.',
            'play' => [
                'Wait near Lorencia for the countdown to end.',
                'The monsters appear 4 to 12 steps outside the safe zone.',
                'Kill the whole wave. The next one comes 10 seconds after the last monster dies.',
                'Every minute the game tells you how many monsters are left and where one of them is.',
                'Stop all six waves before the 20 minutes run out.',
            ],
            'reward' => [
                'If all monsters are killed in time, the whole server gets a bonus for 30 minutes: +200 to the experience rate and +10 percent item drop chance.',
                'The bonus adds up with Happy Hour and Common Goal.',
                'The monsters also give their usual experience and items.',
            ],
            'out' => [
                'Nothing puts you out. If you die, you can come back.',
                'If the time runs out, the monsters disappear and there is no bonus.',
            ],
            'commands' => 'No commands. Go to Lorencia.',
        ],
        'bounty' => [
            'title' => 'Bounty',
            'excerpt' => 'One player agrees to be the target. If they survive 10 minutes, they win. If not, the hunter wins.',
            'what' => 'The server asks a random player whether they want to be the target. If they agree, everybody else can hunt them.',
            'when' => 'By default the server starts looking for a target every day at 18:30. It looks for 5 minutes at most. The hunt lasts 10 minutes. See the exact time on the “Events” page.',
            'who' => [
                'A player from level 150 to 400 can be the target.',
                'Anybody can hunt.',
                'At least 5 players must be in the game.',
            ],
            'enter' => 'There is no sign-up. If the server picks you, you see a message that nobody else sees. You have 30 seconds to answer. If you refuse or do not answer, the server asks somebody else.',
            'play' => [
                'If you are asked, type /bounty yes or /bounty no.',
                'When somebody agrees, the game announces their name and where they are.',
                'The place of the target is announced again every minute.',
                'If you are the target: move, run and stay alive for 10 minutes.',
                'If you are a hunter: find the target and kill them.',
            ],
            'reward' => [
                'If the target survives to the end, the target wins 20 credits.',
                'If a player kills the target, that player wins 20 credits.',
                'There is no reward if both play from the same internet address.',
                'Killing the target does not make you a murderer, and the death costs the target nothing.',
            ],
            'out' => [
                'The target loses by leaving the game.',
                'The target loses by dying from anything else, for example a monster.',
                'The target loses after more than 60 seconds in total where nobody can hit them, for example in a safe zone.',
            ],
            'commands' => [
                '/bounty yes – you agree to be the target.',
                '/bounty no – you refuse.',
                'The commands work only when the server has asked you, within 30 seconds.',
            ],
        ],
        'quiz' => [
            'title' => 'Quiz',
            'excerpt' => 'Five questions in the chat. The first right answer to each of them gives 3 credits.',
            'what' => 'The game asks 5 questions in a golden message on the screen. Whoever types the right answer first wins.',
            'when' => 'By default every day at 17:00, after a 2 minute countdown. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'There is no sign-up. You can answer from anywhere in the game.',
            'play' => [
                'Read the question on the screen. You have 40 seconds, and it is shown again halfway through.',
                'Type the answer in the normal chat, with no command before it.',
                'Cyrillic works too. Capital letters and extra spaces do not matter.',
                'You have 5 tries for each question.',
                'The next question comes after 10 seconds.',
            ],
            'reward' => 'The first right answer to each question gives 3 credits. With five questions you can win up to 15 credits.',
            'out' => [
                'Answers in the party chat (~), in the guild chat (@) and in a whisper do not count.',
                'After 5 wrong tries you wait for the next question.',
                'If you are banned from the chat, you cannot take part.',
            ],
            'commands' => 'No commands. Type the answer straight into the chat.',
        ],
        'common-goal' => [
            'title' => 'Common Goal',
            'excerpt' => 'The whole server kills 30,000 monsters together before midnight and gets a bonus for one hour.',
            'what' => 'One task for everybody: to kill 30,000 monsters together in a day.',
            'when' => 'By default every day from 08:00 until midnight. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'There is no sign-up. Play as usual.',
            'play' => [
                'Kill monsters wherever you like. Each one counts, and so do those killed by your summoned monster.',
                'Watch the messages at 25, 50 and 75 percent. They tell you how many are left.',
            ],
            'reward' => [
                'Once the goal is reached, the whole server gets a bonus for 60 minutes: +200 to the experience rate and +10 percent item drop chance.',
                'The bonus adds up with Happy Hour.',
                'There is no winner and no ranking.',
            ],
            'out' => 'Nothing puts you out. If the goal is not reached by midnight, there is no bonus.',
            'commands' => 'No commands.',
        ],
        'blood-castle' => [
            'title' => 'Blood Castle',
            'excerpt' => 'Cross the bridge, break the gate and return the Archangel\'s weapon. The winner takes Box of Kundun +5 and 10 credits.',
            'what' => 'A castle full of monsters where you have to find the Archangel\'s weapon and give it back. There are six castles by level.',
            'when' => 'By default every hour at :30. The entrance opens 5 minutes earlier. The game lasts 15 minutes. See the exact time on the “Events” page.',
            'who' => [
                'Castle 1: level 15–80',
                'Castle 2: level 81–130',
                'Castle 3: level 131–180',
                'Castle 4: level 181–230',
                'Castle 5: level 231–280',
                'Castle 6: level 281–350',
                'For Magic Gladiators: 10–60, 61–110, 111–160, 161–210, 211–260 and 261–350.',
                'Each castle has room for 15 players. Murderers are not let in.',
            ],
            'enter' => [
                'You need an Invisibility Cloak of the level of your castle.',
                'Collect a Scroll of Archangel and a Blood Bone of the same level. Ordinary monsters drop them. Stronger monsters drop higher levels.',
                'Mix them at the Chaos Goblin in Noria. From level 2 up add a Jewel of Chaos. The chance is 80 percent.',
                'While the entrance is open, talk to the Archangel\'s messenger in Lorencia or Devias.',
            ],
            'play' => [
                'Wait for one minute at the entrance.',
                'Kill the monsters in front of the bridge: 40 for each player in the castle. The bridge then comes down.',
                'Cross the bridge and break the gate.',
                'Kill the monsters behind the gate. The statue then appears.',
                'Break the statue. The Archangel\'s weapon falls from it.',
                'Take the weapon and bring it to the Archangel at the start of the castle.',
            ],
            'reward' => [
                'The player who returns the weapon wins. They get 10 credits and Box of Kundun +5: from 3 boxes in castle 1 to 15 boxes in castle 6.',
                'The winner also gets Zen: from 20,000 in castle 1 to 250,000 in castle 6.',
                'The others in the castle get less Zen and experience.',
                'The sooner the weapon is returned, the more experience there is.',
            ],
            'out' => [
                'Leaving the castle.',
                'If you die or leave with the weapon, it falls to the ground and somebody else can take it.',
                'If the time runs out, there is no winner.',
            ],
            'commands' => 'No commands. You enter with an Invisibility Cloak at the messenger.',
        ],
        'devil-square' => [
            'title' => 'Devil Square',
            'excerpt' => '20 minutes against waves of monsters. The more points you collect, the better the reward.',
            'what' => 'An arena where monsters never stop coming. Players are ranked by points. There are four squares by level.',
            'when' => 'By default once an hour. The entrance is open for 5 minutes and the game lasts 20. The hour counts from the start of the server, so watch for the messages 15, 10 and 5 minutes before it opens. See also the “Events” page.',
            'who' => [
                'Square 1: level 10–99',
                'Square 2: level 100–179',
                'Square 3: level 180–249',
                'Square 4: level 250 and above',
                'For Magic Gladiators the level counts as about one and a half times higher.',
                'Each square has room for 20 players. Murderers are not let in.',
            ],
            'enter' => [
                'You need an invitation of the level of your square.',
                'Collect a Devil\'s Eye and a Devil\'s Key of the same level. Ordinary monsters drop them.',
                'Mix them with a Jewel of Chaos at the Chaos Goblin in Noria. The chance is 80, 75, 70 or 60 percent for level 1, 2, 3 and 4.',
                'While the entrance is open, talk to Charon in Noria or Lorencia.',
            ],
            'play' => [
                'Enter before the entrance closes.',
                'Kill monsters. Each one gives points.',
                'Bosses appear in the 15th minute.',
                'Stay alive to the end to be in the ranking.',
            ],
            'reward' => [
                'Everybody who stays to the end gets experience and Zen by their place.',
                'The first one gets the most: from 4000 experience and 30,000 Zen in square 1 to 10,000 experience and 70,000 Zen in square 4.',
                'The first one also gets 10 credits, if they have points from killed monsters.',
            ],
            'out' => [
                'Death takes you out of the ranking.',
                'So does leaving the square.',
            ],
            'commands' => 'No commands. You enter with an invitation at Charon.',
        ],
        'sky-event' => [
            'title' => 'Sky Event',
            'excerpt' => 'Five minutes in Icarus. Whoever kills the most monsters takes an excellent item +11.',
            'what' => 'A short fight against monsters in Icarus. The player with the most killed monsters wins.',
            'when' => 'By default every day at 19:00. The entrance is open for only 1 minute and the fight lasts 5 minutes. See the exact time on the “Events” page.',
            'who' => [
                'Players from level 200 up. There are 10 places.',
                'You need wings or a Dinorant.',
                'You cannot enter with a Uniria or while transformed by a ring.',
            ],
            'enter' => 'While the entrance is open, talk to the guard in the centre of Lorencia (around 130,133). He moves you at once.',
            'play' => [
                'Be next to the guard exactly when the event starts. You have only one minute.',
                'Enter and wait for the monsters to appear.',
                'Kill as many as you can. Killed ones return after 10 seconds.',
                'The last blow on the monsters of the event counts. Killed players do not count.',
            ],
            'reward' => [
                'The player with the most kills gets one random excellent item +11. It falls at their feet in Lorencia.',
                'In a draw the one who reached the number first wins.',
            ],
            'out' => [
                'Death.',
                'Leaving Icarus or the game.',
            ],
            'commands' => 'No commands. You enter through the guard in Lorencia.',
        ],
        'red-dragon' => [
            'title' => 'Red Dragon invasion',
            'excerpt' => 'Every 30 minutes red dragons attack one of the three starting maps. They drop jewels and Zen.',
            'what' => 'Red dragons attack Lorencia, Devias or Noria. The game announces which map it is.',
            'when' => 'By default every 30 minutes, on the hour and at :30. The invasion lasts 5 minutes. See also the “Events” page.',
            'who' => 'All players. The dragons are level 60.',
            'enter' => 'There is no sign-up. Go to the announced map and find them.',
            'play' => [
                'Wait for the message with the map.',
                'Find the dragons. They are outside the town.',
                'Kill them. During these 5 minutes killed dragons come back.',
            ],
            'reward' => [
                'The dragon drops piles of Zen, a Jewel of Bless or a Jewel of Soul.',
                'The reward is reserved for the player with the most damage.',
            ],
            'out' => 'Nothing puts you out. The usual rules of the map apply.',
            'commands' => 'No commands.',
        ],
        'zaikan-death-king' => [
            'title' => 'Zaikan and Death King',
            'excerpt' => 'Every hour Zaikan attacks Devias and the Death King attacks Lorencia or Noria. They drop wings and Box of Kundun +2.',
            'what' => 'Two kinds of bosses appear with their guards. Zaikan comes with soldiers in Devias, and the Death King with Death Bones in Lorencia or Noria.',
            'when' => 'By default every hour on the hour. Killed ones do not return before the next wave. See also the “Events” page.',
            'who' => 'All players. The Death King and his guards are around level 40, Zaikan and his soldiers around level 55.',
            'enter' => 'There is no sign-up. Go to the map and look for them outside the town.',
            'play' => [
                'Be on the map on the hour.',
                'Find the bosses. The guards stand close to them.',
                'Do the most damage so that the drop is yours.',
            ],
            'reward' => [
                'The Death King drops first level wings. They are reserved for the player with the most damage.',
                'Zaikan drops a Box of Kundun +2. Throw the box on the ground to open it.',
            ],
            'out' => 'Nothing puts you out. The usual rules of the map apply.',
            'commands' => 'No commands.',
        ],
        'golden-monsters' => [
            'title' => 'Golden Monsters',
            'excerpt' => 'Golden monsters appear on the maps every hour. Each one drops a Box of Kundun with an excellent item.',
            'what' => 'Golden monsters appear at random places. Each main monster drops a Box of Kundun.',
            'when' => 'By default every 60 minutes. The first time after a server start is between :30 and :35. See also the “Events” page.',
            'who' => 'All players. The stronger the monster, the better the box.',
            'enter' => 'There is no sign-up. Go to the map and look for them.',
            'play' => [
                'Pick a monster for your strength from the list below.',
                'Find it on the map. 5 of each kind appear.',
                'Do the most damage so that the box is yours.',
                'Throw the box on the ground to open it.',
            ],
            'reward' => [
                'Golden Goblin (Lorencia or Noria) – Box of Kundun +1',
                'Titan (Devias) – Box of Kundun +2',
                'Golden Dragon (Lorencia, Noria or Devias) – Box of Kundun +3',
                'Devil Lizard King (Atlans) – Box of Kundun +4',
                'Tantallos (Tarkan) – Box of Kundun +5',
                'The box holds an excellent item. The helpers of the bosses drop no box.',
            ],
            'out' => 'Nothing puts you out. Monsters that are not killed are replaced at the next appearance.',
            'commands' => 'No commands.',
        ],
        'golden-archer' => [
            'title' => 'Golden Archer',
            'excerpt' => 'An NPC in Lorencia who collects the Stones that monsters drop.',
            'what' => 'The Golden Archer is an NPC who records the Stones you collect on your account.',
            'when' => 'At any time. The NPC is always in place.',
            'who' => 'All players. The count belongs to the account, not to one hero.',
            'enter' => 'Go to Lorencia at 134,128 and talk to the Golden Archer.',
            'play' => [
                'Kill monsters. Outside Blood Castle they rarely drop a Stone.',
                'Bring the Stones to the Golden Archer.',
                'Register them one by one in the window. It also shows you the total.',
            ],
            'reward' => [
                'By default the NPC only counts the Stones. Registering them gives no item or Zen by itself.',
                'The server can also use Renas instead of Stones. Then 10 registered Renas give a lucky number, and each registered Rena can be exchanged for 3000 Zen.',
            ],
            'out' => 'Nothing. You can go on whenever you like.',
            'commands' => 'No commands.',
        ],
        'find-event' => [
            'title' => 'Find Event',
            'excerpt' => 'An NPC hides on a random map. The first one to talk to it wins 10 credits.',
            'what' => 'A merchant hides at a random place. The first player to find and talk to it wins.',
            'when' => 'By default a 5 minute countdown starts every day at 18:00. Then there are 10 minutes to search. See the exact time on the “Events” page.',
            'who' => 'All players who can reach the map.',
            'enter' => 'There is no sign-up. The game announces the map: Lorencia, Dungeon, Devias, Noria, Lost Tower, Atlans, Tarkan or Icarus.',
            'play' => [
                'Wait for the message with the map.',
                'Go there and look around. The NPC is visible only from nearby and is not marked on the map.',
                'When you see it, talk to it.',
            ],
            'reward' => 'The first one to talk to it wins 10 credits. There is a reward for one player only.',
            'out' => 'Nothing puts you out. If nobody finds the merchant in 10 minutes, it leaves.',
            'commands' => 'No commands. Talk to the NPC.',
        ],
        'drop-event' => [
            'title' => 'Drop Event',
            'excerpt' => '10 to 20 items fall in one of the towns. Whoever picks them up keeps them.',
            'what' => 'Items fall on the ground in the safe zone of one town.',
            'when' => 'By default a 5 minute countdown starts every day at 20:00. See the exact time on the “Events” page.',
            'who' => 'All players.',
            'enter' => 'There is no sign-up. The game announces the town: Lorencia, Devias or Noria.',
            'play' => [
                'Make room in your inventory.',
                'Wait for the message with the town and go there.',
                'Pick the items up from the ground. They lie at random places in the safe zone.',
            ],
            'reward' => [
                '10 to 20 items fall: jewels, weapons and parts of sets.',
                'Some are excellent. A few have the highest level and all options.',
                'The items are not reserved for anybody. The first one to pick them up keeps them.',
            ],
            'out' => 'Nothing puts you out.',
            'commands' => 'No commands.',
        ],
        'race-event' => [
            'title' => 'Race Event',
            'excerpt' => 'Three laps on the track near Lorencia. The first one home wins 20 credits.',
            'what' => 'A running race on a fenced track north of Lorencia.',
            'when' => 'By default a 5 minute countdown starts every day at 22:00. The race lasts 10 minutes at most. See the exact time on the “Events” page.',
            'who' => 'All players. At least 2 are needed. Wings, fast boots, Uniria and Dinorant are allowed by default.',
            'enter' => 'There is no sign-up. Stand in the waiting place before the start: from 124 to 128 and from 73 to 78 in Lorencia. Everybody who is there at the start takes part.',
            'play' => [
                'Go to the waiting place and do not cross the start line. It is at coordinate 72.',
                'Wait for the count: the last seconds are announced to everybody.',
                'After the start pass the three checkpoints in order and then the finish. That is one lap.',
                'If you miss a checkpoint, the lap does not count. The game tells you which one is missing.',
                'Run 3 laps.',
            ],
            'reward' => 'The first one to complete 3 laps wins 20 credits. If nobody finishes in time, there is no winner.',
            'out' => [
                'A false start: if you go before the signal, you are disqualified.',
                'Teleport or warp, also by a party member.',
                'Death, leaving the map or the game.',
                'Players cannot hit you during the race, but monsters can.',
            ],
            'commands' => 'No commands. Stand in the waiting place.',
        ],
        'battle-soccer' => [
            'title' => 'Battle Soccer',
            'excerpt' => 'Two guilds, one ball and two goals in the Stadium. The first to 100 points wins.',
            'what' => 'A match between two guilds on the field in the Stadium. The ball moves when you hit it.',
            'when' => 'At any time, whenever two guilds agree. Only one match can be played on the field at a time.',
            'who' => 'The masters of the two guilds and the members who are in their party.',
            'enter' => 'The guild master types /battlesoccer and the name of the other guild. When the other master accepts, the teams are moved to the field.',
            'play' => [
                'Before the challenge the guild master gathers the players in a party.',
                'The match starts 10 seconds after the teams enter.',
                'Hit the ball with a weapon or a spell. It rolls in the direction of the blow.',
                'Put it in the other goal: one goal is 20 points.',
                'A killed player of the other team gives 1 point, a killed guild master 2 points.',
                'If you die, you come back on the field.',
            ],
            'reward' => 'The first guild to reach 100 points wins. The win is added to the score of the guild. There are no credits or items.',
            'out' => [
                'If a guild master leaves, the match is over.',
                'A guild master can give the match up with /warend.',
                'During the match /move does not work on the field.',
            ],
            'commands' => [
                '/battlesoccer GuildName – challenges another guild. Guild masters only.',
                '/warend – gives the match up. Guild masters only.',
            ],
        ],
        'happy-hour' => [
            'title' => 'Happy Hour',
            'excerpt' => 'One hour with more experience and more items for the whole server.',
            'what' => 'For one hour everybody gets more experience and monsters drop more items.',
            'when' => 'By default every day at 21:00, and also at 19:00 on Sunday and Monday. It lasts 60 minutes. See the exact time on the “Events” page.',
            'who' => 'All players. There is no level limit.',
            'enter' => 'There is no sign-up. The bonus starts by itself.',
            'play' => [
                'Wait for the message that it has started.',
                'Kill monsters as usual.',
            ],
            'reward' => [
                '+400 to the experience rate.',
                '+10 percent item drop chance.',
                'The bonus adds up with Common Goal and Town Defence.',
            ],
            'out' => 'Nothing. The bonus ends by itself after 60 minutes.',
            'commands' => 'No commands.',
        ],
        'party-bonus' => [
            'title' => 'Party Bonus',
            'excerpt' => 'Half an hour with more experience for everybody who plays in a party.',
            'what' => 'For 30 minutes everybody in a party gets more experience.',
            'when' => 'By default every day at 12:00. It lasts 30 minutes. See the exact time on the “Events” page.',
            'who' => 'All players who are in a party.',
            'enter' => 'There is no sign-up. Join a party and the bonus starts by itself.',
            'play' => [
                'Gather a party before the start.',
                'Kill monsters together with your party.',
            ],
            'reward' => '+10 to the experience rate for everybody in a party.',
            'out' => 'If you leave the party, the bonus stops for you.',
            'commands' => 'There is no command for this event.',
        ],
        'lucky-jewels-mixes' => [
            'title' => 'Lucky Jewels and Lucky Mixes',
            'excerpt' => 'Two short events with a better chance: for Jewel of Soul and Life, and for the +10 and +11 mixes.',
            'what' => 'Lucky Jewels raises the success chance of the Jewel of Soul and the Jewel of Life. Lucky Mixes raises the chance of the +10 and +11 mixes in the Chaos Machine.',
            'when' => [
                'Lucky Mixes: by default every day at 10:00, for 5 minutes.',
                'Lucky Jewels: by default every day at 15:00, for 5 minutes.',
                'See the exact time on the “Events” page.',
            ],
            'who' => 'All players.',
            'enter' => 'There is no sign-up. The bonus starts by itself for the whole server.',
            'play' => [
                'Get your items and jewels ready in advance. You have only 5 minutes.',
                'For Lucky Mixes be at the Chaos Goblin in Noria before the start.',
                'Wait for the message that the event has started.',
                'Use the jewels or make the mix.',
            ],
            'reward' => [
                'Lucky Jewels: +5 percent chance for Jewel of Soul and Jewel of Life.',
                'Lucky Mixes: +10 percent chance for the +10 mix and +5 percent for the +11 mix.',
            ],
            'out' => 'Nothing. But even with the bonus a try can fail.',
            'commands' => 'No commands.',
        ],
        'event-boxes' => [
            'title' => 'Event boxes',
            'excerpt' => 'Star of Christmas, Firecracker, Heart of Love, medals and Box of Gold: where they drop and what is inside.',
            'what' => 'Ordinary monsters sometimes drop boxes. Open them and you get an item.',
            'when' => 'At any time.',
            'who' => 'All players. The box is reserved for the player with the most damage to the monster.',
            'enter' => [
                'Star of Christmas – drops in Devias.',
                'Firecracker – drops from monsters of level 17 and above, if you are in a party.',
                'Heart of Love – drops from monsters of level 17 and above.',
                'Silver Medal – drops in Dungeon and Devias.',
                'Gold Medal – drops in Lost Tower, Atlans and Tarkan.',
                'Box of Gold – drops on every map with ordinary monsters.',
            ],
            'play' => [
                'Kill monsters on the maps in the list.',
                'Pick the box up.',
                'Throw it on the ground to open it.',
                'Pick up the item. It is reserved for you.',
            ],
            'reward' => [
                'Star of Christmas, Firecracker, Heart of Love and the medals hold a jewel (Chaos, Bless, Soul, Life or Creation), a Rena or a feather.',
                'Box of Gold most often holds a Rena, otherwise an item from the same list.',
            ],
            'out' => 'Nothing.',
            'commands' => 'No commands.',
        ],
    ],
];
