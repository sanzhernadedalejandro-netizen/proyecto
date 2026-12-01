def calcular(peso,altura):
    return peso/(altura**2)
def clasificacion_imc_adulto(imc):
    if imc < 18.5:
        return "Bajo peso"
    elif imc < 25:
        return "Peso normal"
    elif imc < 30:
        return "Sobrepeso"
    else:
        return "Obesidad"
def clasificacion_imc_mayores(imc):
    if imc < 22:
        return "Bajo peso"
    elif imc < 27:
        return "Peso normal"
    else:
        return "Sobrepeso/Obesidad"
def main():
    print("=====calculando=====")
    try:
        nombre=str(input("benas como te llamas: "))
        edad=int(input("cunatos años tienes: "))
        peso=float(input("cuanto pesas en (kg): "))
        altura=float(input("cuanto mides :"))
        if peso<=0 or altura<=0 or edad<=0:
            print("La edad, el peso y la altura deben ser mayores que 0.")
            return
        imc=calcular(peso,altura)
        casificacion=0
        if edad<65:
            casificacion=clasificacion_imc_adulto(imc)
        else:
            casificacion=clasificacion_imc_mayores(imc)
        print("nombre:",nombre,"\n edad:",edad,"\n peso:",peso,"\n altura:",altura,"\n tu estado de salud es:",casificacion)
    except ValueError:
        print("Por favor, introduce solo números válidos.")
if __name__ == "__main__":
    main()