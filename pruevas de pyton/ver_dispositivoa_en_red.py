import nmap

nmap_path = [r"C:\Program Files (x86)\Nmap\nmap.exe", r"C:\Archivos de programa (x86)\Nmap\nmap.exe"]
scanner = nmap.PortScanner(nmap_search_path=nmap_path)
print("¡Nmap cargado correctamente!")

desea = input("¿Desea ver los dispositivos conectados? (Si/No): ")

if desea.strip().lower() in ["si", "sí", "s"]:
    print("Escaneando la red, puede tardar unos minutos...")

    # -O = detectar sistema operativo, -F = solo los puertos más comunes (más rápido)
    scanner.scan(hosts="192.168.1.0/24", arguments="-O -F")
    dispositivos = scanner.all_hosts()

    print("Dispositivos conectados:", len(dispositivos))

    for i, ip in enumerate(dispositivos, start=1):
        host = scanner[ip]

        # Fabricante (solo sale si lo ejecutas como administrador)
        mac = host["addresses"].get("mac", "desconocida")
        if mac != "desconocida":
            fabricante = host["vendor"].get(mac, "desconocido")
        else:
            fabricante = "desconocido"

        # Sistema operativo (el primero de la lista es el más probable)
        if host.get("osmatch"):
            mejor = host["osmatch"][0]
            sistema = mejor["name"] + " (" + mejor["accuracy"] + "%)"
        else:
            sistema = "desconocido"

        print("Dispositivo", i, "| IP:", ip, "| Fabricante:", fabricante, "| Sistema:", sistema)
else:
    print("De acuerdo, no se muestra nada.")