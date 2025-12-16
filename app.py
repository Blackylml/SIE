import qrcode
from reportlab.lib.pagesizes import A4
from reportlab.pdfgen import canvas
from reportlab.lib.units import mm
from reportlab.lib.utils import ImageReader
from reportlab.lib.colors import black, red, blue, green
import io
from datetime import datetime
import os
from PIL import Image, ImageDraw

def generar_qrs_pdf(inicio, fin, archivo_pdf, tam_qr_mm=20, margen_mm=5, logo_path=None, fill_color="black", back_color="white", guias_recorte=True):
    # Año actual
    año_actual = datetime.now().year

    # Configuración de página
    ancho_pagina, alto_pagina = A4
    tam_qr = tam_qr_mm * mm
    margen = margen_mm * mm
    espacio_texto = 6 * mm  # espacio extra para que no se corte el texto

    # Calcular cuántos QR caben por fila y columna (con espacio para texto)
    qrs_por_fila = int((ancho_pagina - 2 * margen) // tam_qr)
    qrs_por_columna = int((alto_pagina - 2 * margen) // (tam_qr + espacio_texto))

    # Crear PDF
    c = canvas.Canvas(archivo_pdf, pagesize=A4)

    x_pos = margen
    y_pos = alto_pagina - margen - tam_qr - espacio_texto

    for i in range(inicio, fin + 1):
        serie = f"EQF-{año_actual}{i:04d}"

        # Generar código QR en memoria
        qr = qrcode.QRCode(box_size=2, border=1)
        qr.add_data(serie)
        qr.make(fit=True)
        img = qr.make_image(fill_color=fill_color, back_color=back_color)
        
        # Agregar logo si se proporciona
        if logo_path and os.path.exists(logo_path):
            logo = Image.open(logo_path)
            # Calcular tamaño del logo (máximo 30% del QR)
            qr_width, qr_height = img.size
            logo_size = int(min(qr_width, qr_height) * 0.3)
            logo = logo.resize((logo_size, logo_size), Image.Resampling.LANCZOS)
            
            # Crear máscara circular para el logo (opcional)
            mask = Image.new('L', (logo_size, logo_size), 0)
            draw = ImageDraw.Draw(mask)
            draw.ellipse((0, 0, logo_size, logo_size), fill=255)
            
            # Pegar logo en el centro del QR
            pos = ((qr_width - logo_size) // 2, (qr_height - logo_size) // 2)
            img.paste(logo, pos, mask)

        # Convertir a ImageReader para reportlab
        buffer = io.BytesIO()
        img.save(buffer, format="PNG")
        buffer.seek(0)
        img_reader = ImageReader(buffer)

        # Dibujar en el PDF
        c.drawImage(img_reader, x_pos, y_pos, width=tam_qr, height=tam_qr)
        
        # Agregar guías de recorte si está habilitado
        if guias_recorte:
            c.setStrokeColor(black)
            c.setLineWidth(0.5)
            # Líneas de esquina para guías de recorte
            guia_len = 3 * mm
            # Esquina superior izquierda
            c.line(x_pos - 1*mm, y_pos + tam_qr + 1*mm, x_pos - 1*mm + guia_len, y_pos + tam_qr + 1*mm)
            c.line(x_pos - 1*mm, y_pos + tam_qr + 1*mm, x_pos - 1*mm, y_pos + tam_qr + 1*mm - guia_len)
            # Esquina superior derecha
            c.line(x_pos + tam_qr + 1*mm, y_pos + tam_qr + 1*mm, x_pos + tam_qr + 1*mm - guia_len, y_pos + tam_qr + 1*mm)
            c.line(x_pos + tam_qr + 1*mm, y_pos + tam_qr + 1*mm, x_pos + tam_qr + 1*mm, y_pos + tam_qr + 1*mm - guia_len)
            # Esquina inferior izquierda
            c.line(x_pos - 1*mm, y_pos - 1*mm, x_pos - 1*mm + guia_len, y_pos - 1*mm)
            c.line(x_pos - 1*mm, y_pos - 1*mm, x_pos - 1*mm, y_pos - 1*mm + guia_len)
            # Esquina inferior derecha
            c.line(x_pos + tam_qr + 1*mm, y_pos - 1*mm, x_pos + tam_qr + 1*mm - guia_len, y_pos - 1*mm)
            c.line(x_pos + tam_qr + 1*mm, y_pos - 1*mm, x_pos + tam_qr + 1*mm, y_pos - 1*mm + guia_len)
        
        c.setFont("Helvetica", 6)
        c.drawCentredString(x_pos + tam_qr / 2, y_pos - 5, serie)

        # Mover posición
        x_pos += tam_qr
        if ((i - inicio + 1) % qrs_por_fila) == 0:
            x_pos = margen
            y_pos -= (tam_qr + espacio_texto)
            if ((i - inicio + 1) % (qrs_por_fila * qrs_por_columna)) == 0 and i != fin:
                c.showPage()
                x_pos = margen
                y_pos = alto_pagina - margen - tam_qr - espacio_texto

    c.save()

    # Crear archivo TXT vacío con el rango
    nombre_txt = f"{inicio}-{fin}.txt"
    with open(nombre_txt, "w", encoding="utf-8") as f:
        pass
    print(f"Archivo TXT creado: {nombre_txt}")

if __name__ == "__main__":
    try:
        inicio = int(input("Ingrese el número de serie inicial: "))
        cantidad = int(input("Ingrese la cantidad de códigos QR a generar: "))
        fin = inicio + cantidad - 1

        # Ejemplo de uso con logo y colores personalizados:
        # generar_qrs_pdf(inicio=inicio, fin=fin, archivo_pdf=f"qrs_{inicio}-{fin}.pdf", 
        #                 tam_qr_mm=20, margen_mm=5, logo_path="logo.png", 
        #                 fill_color="blue", back_color="white", guias_recorte=True)
        
        generar_qrs_pdf(inicio=inicio, fin=fin, archivo_pdf=f"qrs_{inicio}-{fin}.pdf", 
                        tam_qr_mm=20, margen_mm=5, logo_path="logo.png", 
                        fill_color="red", back_color="white", guias_recorte=True)
        print(f"PDF generado con éxito: qrs_{inicio}-{fin}.pdf")
    except ValueError:
        print("Por favor, ingrese un número válido.")
