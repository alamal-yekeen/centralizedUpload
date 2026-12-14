IF NOT EXISTS (SELECT 1 FROM sys.tables WHERE name = 'UploadLog')
BEGIN
    CREATE TABLE UploadLog (
        Id          INT IDENTITY(1,1) PRIMARY KEY,
        ConfigId    INT NOT NULL,
        FileName    NVARCHAR(255) NOT NULL,
        StoredPath  NVARCHAR(500) NOT NULL,
        RowCount    INT NOT NULL,
        UploadedAt  DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
        UploadedBy  NVARCHAR(100) NULL,
        Status      NVARCHAR(20) NOT NULL DEFAULT 'Success',
        CONSTRAINT FK_UploadLog_Config FOREIGN KEY (ConfigId) REFERENCES UploadConfig(id)
    );
    CREATE INDEX IX_UploadLog_ConfigId ON UploadLog(ConfigId);
    CREATE INDEX IX_UploadLog_UploadedAt ON UploadLog(UploadedAt DESC);
END