import nmap

# 1. Corregimos la ruta ("programa" con 'r') y la dejamos configurada
nmap_path = [r"C:\Program Files (x86)\Nmap\nmap.exe", r"C:\Archivos de programa (x86)\Nmap\nmap.exe"] 

# 2. Creamos el scanner usando la ruta (SOLO UNA VEZ)
scanner = nmap.PortScanner(nmap_search_path=nmap_path)

print("¡Nmap cargado correctamente!")

# 3. Pedimos la IP al usuario
ip = input("Escribe tu dirección IP: ")
print("Esta es la IP que escribiste:", ip)

# 4. Realizamos el escaneo
scanner.scan(ip)

# 5. Mostramos los resultados obtenidos
print("Hosts encontrados:", scanner.all_hosts())
