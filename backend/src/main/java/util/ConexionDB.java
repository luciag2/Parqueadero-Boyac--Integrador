package util;

import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.SQLException;

/**
 * Utilidad de conexión a MySQL.
 * Proporciona una nueva conexión por llamada (sin pool).
 * Ventaja: sencillez educativa. Riesgo: bajo alto volumen,
 * crear conexiones es costoso. Para producción usar HikariCP u otro pool.
 */
public class ConexionDB {

    private static final String URL    = "jdbc:mysql://localhost:3306/parqueadero_boyaca"
                                        + "?useSSL=false&allowPublicKeyRetrieval=true"
                                        + "&serverTimezone=America/Bogota"
                                        + "&characterEncoding=utf8";
    private static final String USUARIO = "root";
    private static final String CLAVE   = "";          // Ajuste según su entorno

    static {
        try {
            Class.forName("com.mysql.cj.jdbc.Driver");
        } catch (ClassNotFoundException e) {
            throw new RuntimeException("Driver MySQL no encontrado: " + e.getMessage());
        }
    }

    /**
     * Abre y retorna una nueva conexión JDBC.
     * El llamador es responsable de cerrarla (try-with-resources recomendado).
     */
    public static Connection getConexion() throws SQLException {
        return DriverManager.getConnection(URL, USUARIO, CLAVE);
    }
}
