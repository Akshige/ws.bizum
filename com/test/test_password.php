CREATE   PROCEDURE [dbo].[sp_user_register]
    @USERNAME NVARCHAR(25),
    @NAME NVARCHAR(25),
    @LASTNAME NVARCHAR(50),
    @PASSWORD NVARCHAR(256),
    @EMAIL NVARCHAR(30),
	@GENDER NVARCHAR(1),
	@DEF_LANG NVARCHAR(3)
AS 
BEGIN
    SET NOCOUNT ON;

    DECLARE @ret INT;
	DECLARE @result BIT;
	DECLARE @USER_ID INT;
    SET @ret = -1;

	-- Verificar SQL Inyection
	IF (dbo.fn_analyze_sql_inyection(@PASSWORD) = 0)
	BEGIN
		SET @ret = 69;
		GOTO ExitProc;
	END
	ELSE
	BEGIN
		-- Verificar si el usuario ya existe
		IF dbo.fn_user_exists(@USERNAME) = 1
		BEGIN
			SET @ret = 409;
			GOTO ExitProc;
		END
		ELSE
		BEGIN
			-- Verificar si el correo electrÃ³nico ya estÃ¡ registrado
			IF dbo.fn_mail_exists(@EMAIL) = 1
			BEGIN
				SET @ret = 408;
				GOTO ExitProc;
			END
			ELSE
			BEGIN
				-- Verificar si el correo electrÃ³nico es vÃ¡lido
				IF dbo.fn_mail_isvalid(@EMAIL) = 0
				BEGIN
					SET @ret = 450;
					GOTO ExitProc;
				END
				ELSE
				BEGIN
					-- Verificar la polÃ­tica de contraseÃ±a
					IF dbo.fn_pwd_checkpolicy(@PASSWORD) = 0
					BEGIN
						SET @ret = 451;
						GOTO ExitProc;
					END
					ELSE
					BEGIN
						-- Verificar el genero
						IF @GENDER NOT IN ('M', 'F', 'O')
						BEGIN
							SET @ret = 410;
							GOTO ExitProc;
						END
						ELSE
						BEGIN
							-- Verificar el idioma por defecto
							IF NOT EXISTS (SELECT 1 FROM LANGUAGES WHERE DEF_LANG = @DEF_LANG)
							BEGIN
								SET @ret = 411;
								GOTO ExitProc;
							END
							ELSE
							BEGIN
								-- Insertar el nuevo usuario si todas las validaciones son exitosas
								EXEC @ret = sp_wdev_user_insert @USERNAME, @NAME, @LASTNAME, @PASSWORD, @EMAIL, @GENDER, @DEF_LANG;

								IF @@ROWCOUNT > 0
								BEGIN
									-- Crear cuenta bancaria 
									SET @USER_ID = (SELECT ID FROM USERS WHERE USERNAME = @USERNAME);
									EXEC @result = dbo.sp_wdev_create_account @USER_ID, @USERNAME, 100;
									IF (@result = 1)
									BEGIN
										SET @ret = 0;  
										GOTO ExitProc;
									END
									ELSE
									BEGIN
										SET @ret = -1  
										GOTO ExitProc;
									END
								END
							END
						END
					END
				END
			END
		END
	END

    ExitProc:
    DECLARE @ResponseXML XML;
    EXEC sp_xml_error_message @RETURN = @ret, @XmlResponse = @ResponseXML OUTPUT, @Action = 'register';
    SELECT @ResponseXML;
END;
GO
/****** Object:  StoredProcedure [dbo].[sp_wdev_check_user_connection]    Script Date: 28/05/2025 13:51:03 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER OFF
GO


public function register($username, $name, $lastname, $password, $email, $gender, $def_lang)
    {
        if (empty($username) || empty($name) || empty($lastname) || empty($password) || empty($email) || empty($gender) || empty($def_lang)) {
            echo "Todos los campos son obligatorios.";
        } else {
            try {
                $result = $this->dbCommand->execute('sp_user_register', array($username, $name, $lastname, $password, $email, $gender, $def_lang));
                $xml = simplexml_load_string($result);
                if ($xml->head->errors->error->num_error == "0") {
                    $register_code = $this->dbCommand->execute('sp_wdev_get_registercode', array($username, 0));

                    // URL del Web App desplegado en Google Apps Script
                    //url pau
                    // $url = 'https://script.google.com/macros/s/AKfycbzs-WaweIA_cKNVVgqqPmianx7dn4wPI7AflDvM78iUcP8pUoYNh5u5Dg7nBlkofdKu/exec';

                    //url Pol
                    $url = 'https://script.google.com/macros/s/AKfycbxAQsgiFCg31C-G1MzD27GjZTo0Owa22XBoGJQzu2AT-WV8lWj76kud2WOuxLaxpH6OYw/exec';

                    // Parámetros del correo electrónico
                    $destinatario = $email;
                    $asunto = 'Código de registro.';
                    $cuerpo = $name . ', su código de verificación es ' . $register_code . '.';
                    $adjunto = null;

                    // Llamada a la función para enviar el correo
                    enviarCorreo($url, $destinatario, $asunto, $cuerpo, $adjunto);
                }
                // Establecer el encabezado para XML
                header('Content-Type: text/xml');

                // Mostrar la respuesta XML
                echo $result;

            } catch (PDOException $e) {
                echo 'Error: ' . $e->getMessage();
            }
        }
    }