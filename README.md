# Sistema de Inventario y Mantenimiento

Un sistema completo para la gestión de equipos de cómputo, accesorios y registro de mantenimientos, desarrollado con PHP, MySQL y Tailwind CSS.

## 🚀 Características Principales

### 📋 Gestión de Equipos
- ✅ CRUD completo de equipos (tablet, laptop, CPU, impresora, monitor)
- ✅ Generación automática de códigos QR únicos
- ✅ Carga opcional de fotos de equipos
- ✅ Campos: ID, tipo, marca, modelo, ubicación, estado
- ✅ Estados: activo, mantenimiento, dado de baja
- ✅ Filtrado y búsqueda avanzada

### 🔧 Gestión de Mantenimientos
- ✅ Registro de mantenimientos (preventivo, correctivo, predictivo)
- ✅ Historial completo por equipo
- ✅ Carga de cartas de conformidad (PDF, Word, imágenes)
- ✅ Control de estado del mantenimiento
- ✅ Actualización automática del estado del equipo
- ✅ Campos: técnico responsable, fechas, observaciones

### 📱 Scanner QR
- ✅ Scanner en tiempo real usando la cámara
- ✅ Entrada manual de códigos QR
- ✅ Registro rápido de mantenimiento desde el scanner
- ✅ Información instantánea del equipo escaneado

### 🔌 Gestión de Accesorios
- ✅ Inventario de periféricos (mouse, teclado, USB, adaptadores, cables)
- ✅ Control de cantidad y estado
- ✅ Estadísticas en tiempo real
- ✅ Estados: disponible, en uso, dañado

### 🔐 Sistema de Autenticación
- ✅ Login seguro con sesiones PHP
- ✅ Control de acceso a todas las funcionalidades
- ✅ Usuario administrador por defecto

### 🎨 Diseño y UX
- ✅ Diseño responsivo con Tailwind CSS
- ✅ Esquema de colores rojo y blanco
- ✅ Animaciones y transiciones suaves
- ✅ Iconos intuitivos y navegación clara
- ✅ Alertas y notificaciones en tiempo real

## 📋 Requisitos del Sistema

- **Servidor Web**: Apache/Nginx
- **PHP**: 7.4 o superior
- **MySQL**: 5.7 o superior
- **Extensiones PHP**: PDO, PDO_MySQL
- **Navegador**: Moderno con soporte para cámara (para scanner QR)

## 🛠️ Instalación

### 1. Preparar el Entorno

```bash
# Si usas XAMPP, coloca los archivos en:
C:\xampp\htdocs\Mantenimiento\

# Si usas WAMP, coloca los archivos en:
C:\wamp64\www\Mantenimiento\
```

### 2. Configurar la Base de Datos

1. **Crear la base de datos:**
   - Abre phpMyAdmin
   - Ejecuta el script SQL incluido en `database.sql`

2. **Configurar conexión:**
   - Edita `config/database.php` si es necesario
   - Por defecto usa: host=localhost, user=root, password=""

### 3. Configurar Permisos

Asegúrate de que las carpetas de uploads tengan permisos de escritura:
```bash
chmod 755 uploads/
chmod 755 uploads/equipos/
chmod 755 uploads/mantenimientos/
```

### 4. Acceder al Sistema

1. Abre tu navegador
2. Ve a: `http://localhost/Mantenimiento/`
3. **Credenciales por defecto:**
   - Usuario: `admin`
   - Contraseña: `password`

## 📊 Estructura de la Base de Datos

### Tabla `equipos`
- `id`: Identificador único del equipo
- `tipo_equipo`: tablet, laptop, cpu, impresora, monitor
- `marca`: Marca del equipo
- `modelo`: Modelo del equipo
- `qr_code`: Código QR único generado automáticamente
- `foto`: Archivo de foto (opcional)
- `estado`: activo, mantenimiento, dado_de_baja
- `ubicacion`: Ubicación física del equipo

### Tabla `mantenimientos`
- `id`: ID del mantenimiento
- `equipo_id`: Referencia al equipo
- `tipo_mantenimiento`: preventivo, correctivo, predictivo
- `descripcion`: Descripción del trabajo realizado
- `tecnico_responsable`: Nombre del técnico
- `fecha_inicio` / `fecha_fin`: Fechas del mantenimiento
- `carta_conformidad`: Archivo de carta de conformidad

### Tabla `accesorios`
- `id`: ID del accesorio
- `tipo_accesorio`: mouse, teclado, usb, adaptador, cable_ethernet, otro
- `marca`, `modelo`, `descripcion`: Información del accesorio
- `cantidad`: Cantidad disponible
- `estado`: disponible, en_uso, dañado

## 🔧 Uso del Sistema

### 1. Gestión de Equipos
- **Agregar**: Click en "Agregar Equipo", completa el formulario
- **Editar**: Click en "Editar" en la tarjeta del equipo
- **Ver Mantenimientos**: Click en "Mantenimientos" en la tarjeta
- **QR**: Cada equipo tiene su código QR visible en la tarjeta

### 2. Scanner QR
- Ve a la sección "Scanner QR"
- Click en "Iniciar Scanner" y permite el acceso a la cámara
- Enfoca el código QR del equipo
- Registra mantenimiento directamente desde la pantalla

### 3. Gestión de Accesorios
- Ve a la sección "Accesorios"
- Agrega, edita o elimina accesorios
- Usa los botones +/- para ajustar cantidades
- Ve estadísticas en tiempo real

### 4. Mantenimientos
- Desde la lista de equipos, click en "Mantenimientos"
- Registra nuevo mantenimiento con todos los detalles
- Sube carta de conformidad (PDF, Word, imágenes)
- Marca como completado cuando termine

## 🎨 Personalización

### Cambiar Colores
El sistema usa variables CSS personalizadas. Para cambiar el esquema de colores, modifica en cada archivo HTML:

```javascript
tailwind.config = {
    theme: {
        extend: {
            colors: {
                primary: '#dc2626',        // Rojo principal
                'primary-dark': '#b91c1c', // Rojo oscuro
                'primary-light': '#fef2f2' // Rojo claro
            }
        }
    }
}
```

### Agregar Nuevos Tipos
Para agregar nuevos tipos de equipos o accesorios, modifica:
1. Los ENUMs en `database.sql`
2. Los options en los formularios HTML
3. Los iconos en los archivos JavaScript

## 📁 Estructura de Archivos

```
Mantenimiento/
├── classes/
│   ├── Auth.php          # Autenticación
│   ├── Equipment.php     # Gestión de equipos
│   ├── Maintenance.php   # Gestión de mantenimientos
│   └── Accessory.php     # Gestión de accesorios
├── config/
│   └── database.php      # Configuración de BD
├── api/
│   ├── equipment.php     # API REST equipos
│   ├── maintenance.php   # API REST mantenimientos
│   ├── accessories.php   # API REST accesorios
│   └── equipment_scanner.php # API para scanner
├── js/
│   ├── equipment.js      # Frontend equipos
│   ├── maintenance.js    # Frontend mantenimientos
│   ├── accessories.js    # Frontend accesorios
│   └── scanner.js        # Frontend scanner QR
├── uploads/
│   ├── equipos/          # Fotos de equipos
│   └── mantenimientos/   # Cartas de conformidad
├── index.php             # Página principal
├── login.php             # Página de login
├── accesorios.php        # Página de accesorios
├── scanner.php           # Página de scanner
├── logout.php            # Cerrar sesión
├── database.sql          # Script de base de datos
└── README.md             # Este archivo
```

## 🔒 Seguridad

- ✅ Validación de sesiones en todas las páginas
- ✅ Protección contra inyección SQL con prepared statements
- ✅ Validación de tipos de archivo en uploads
- ✅ Sanitización de datos de entrada
- ✅ Controles de acceso en APIs

## 🚀 Próximas Mejoras

- [ ] Dashboard con gráficos y estadísticas
- [ ] Notificaciones por email
- [ ] Exportación a Excel/PDF
- [ ] Backup automático de base de datos
- [ ] App móvil nativa
- [ ] Integración con Active Directory

## 🐛 Solución de Problemas

### Scanner QR no funciona
- Verifica permisos de cámara en el navegador
- Usa HTTPS en producción (requerido para cámara)
- Comprueba que el navegador soporte la API de cámara

### Errores de upload
- Verifica permisos de escritura en carpetas uploads/
- Aumenta `upload_max_filesize` en php.ini si es necesario
- Revisa los tipos MIME permitidos en las clases PHP

### Problemas de base de datos
- Verifica credenciales en `config/database.php`
- Asegúrate de que MySQL esté corriendo
- Importa completamente el script `database.sql`

## 🤝 Soporte

Para reportar bugs o solicitar funcionalidades:

1. Crea un issue describiendo el problema
2. Incluye pasos para reproducir el error
3. Especifica tu entorno (PHP, MySQL, navegador)

## 📄 Licencia

Este proyecto es de código abierto. Puedes usarlo, modificarlo y distribuirlo libremente.

---

**¡Sistema listo para usar! 🎉**

El sistema está completamente funcional y listo para gestionar tu inventario de equipos y mantenimientos.