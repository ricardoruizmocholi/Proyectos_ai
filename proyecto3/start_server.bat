@echo off
title RAG Server — Proyecto 3 IA (DAW2)
cd /d "%~dp0"
color 0B

echo.
echo  =========================================================
echo    RAG Server — Proyecto 3 IA (DAW2)
echo    http://127.0.0.1:5001
echo  =========================================================
echo.

:: ── PASO 1: Localizar Python ──────────────────────────────────────────────────
set PY=

:: 1a. Instalacion estandar en PATH (python o py)
for %%C in (python py python3) do (
    if not defined PY (
        where %%C >nul 2>&1
        if not errorlevel 1 (
            %%C -c "import sys; sys.exit(0 if sys.version_info >= (3,8) else 1)" >nul 2>&1
            if not errorlevel 1 (
                set PY=%%C
            )
        )
    )
)

:: 1b. pgAdmin (Python 3.13 con pip — detectado en esta maquina)
if not defined PY (
    set _pgpy="C:\Program Files\PostgreSQL\17\pgAdmin 4\python\python.exe"
    if exist %_pgpy% (
        %_pgpy% -c "import sys; sys.exit(0)" >nul 2>&1
        if not errorlevel 1 (
            set PY=%_pgpy%
        )
    )
)

:: 1c. Rutas de instalacion estandar de Windows
if not defined PY (
    for %%V in (313 312 311 310 39 38) do (
        if not defined PY (
            if exist "%LOCALAPPDATA%\Programs\Python\Python%%V\python.exe" (
                set PY="%LOCALAPPDATA%\Programs\Python\Python%%V\python.exe"
            )
            if exist "C:\Python%%V\python.exe" (
                set PY="C:\Python%%V\python.exe"
            )
        )
    )
)

:: 1d. No encontrado
if not defined PY (
    color 0C
    echo  [ERROR] Python no encontrado en esta maquina.
    echo.
    echo  Soluciones:
    echo    A) Descarga e instala Python desde:
    echo       https://www.python.org/downloads/windows/
    echo       Marca la opcion "Add python.exe to PATH"
    echo.
    echo    B) Si ya tienes Python instalado, abre una nueva terminal
    echo       (PowerShell / CMD) y ejecuta: python --version
    echo       Si funciona, cierra y vuelve a abrir este .bat
    echo.
    pause
    exit /b 1
)

echo  [OK] Python encontrado: %PY%
%PY% --version
echo.

:: ── PASO 2: Verificar / instalar dependencias ──────────────────────────────────
echo  [*] Verificando dependencias (flask, requests, chromadb)...

%PY% -c "import flask, requests" >nul 2>&1
if errorlevel 1 (
    echo  [*] Instalando flask y requests...
    %PY% -m pip install --user --quiet flask requests
    if errorlevel 1 (
        echo  [ERROR] No se pudo instalar flask/requests.
        echo  Prueba: %PY% -m pip install flask requests
        pause & exit /b 1
    )
)

:: Intentar chromadb (puede fallar sin herramientas de compilacion)
%PY% -c "import chromadb" >nul 2>&1
if errorlevel 1 (
    echo  [*] Instalando chromadb...
    %PY% -m pip install --user --quiet chromadb
)

:: Decidir que servidor usar
%PY% -c "import chromadb" >nul 2>&1
if not errorlevel 1 (
    set SERVER=rag_server.py
    echo  [OK] ChromaDB disponible → usando rag_server.py
) else (
    set SERVER=rag_server_lite.py
    echo  [AVISO] ChromaDB no disponible → usando rag_server_lite.py ^(sin ChromaDB^)
)
echo.

:: ── PASO 3: Verificar puerto 5001 libre ───────────────────────────────────────
netstat -an 2>nul | findstr ":5001 " >nul 2>&1
if not errorlevel 1 (
    echo  [AVISO] Puerto 5001 ya ocupado. El servidor puede estar corriendo ya.
    echo  Comprueba: http://127.0.0.1:5001/health
    echo.
    start "" "http://127.0.0.1:5001/health"
    pause
    exit /b 0
)

:: ── PASO 4: Arrancar servidor ─────────────────────────────────────────────────
echo  =========================================================
echo    Iniciando: %SERVER%
echo    URL: http://127.0.0.1:5001
echo.
echo    PRIMERA EJECUCION: el servidor arranca de inmediato.
echo    La indexacion corre en segundo plano (puede tardar
echo    varios minutos mientras Ollama genera embeddings).
echo    Consulta el progreso en esta ventana.
echo.
echo    Ctrl+C para detener.
echo  =========================================================
echo.

%PY% %SERVER%

echo.
echo  El servidor se ha detenido.
pause
