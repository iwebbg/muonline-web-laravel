IF COL_LENGTH(N'dbo.Character', N'GrandResets') IS NULL
BEGIN
    ALTER TABLE [dbo].[Character]
    ADD [GrandResets] [int] NOT NULL
        CONSTRAINT [DF_Character_GrandResets] DEFAULT (0) WITH VALUES;
END;

IF OBJECT_ID(N'dbo.MEMB_CREDITS', N'U') IS NULL
BEGIN
    CREATE TABLE [dbo].[MEMB_CREDITS] (
        [memb___id] [varchar](10) NOT NULL,
        [credits] [int] NOT NULL
            CONSTRAINT [DF_MEMB_CREDITS_credits] DEFAULT (0),
        CONSTRAINT [PK_MEMB_CREDITS] PRIMARY KEY CLUSTERED ([memb___id] ASC)
    );
END;
