package model;

/**
 * Entidad Vehículo.
 * Serializa a JSON manualmente (sin librerías externas).
 */
public class Vehiculo {

    private int    id;
    private String placa;
    private String tipo;        // CARRO | MOTO | CAMION
    private String propietario;
    private String telefono;

    public Vehiculo() {}

    public Vehiculo(int id, String placa, String tipo, String propietario, String telefono) {
        this.id          = id;
        this.placa       = placa;
        this.tipo        = tipo;
        this.propietario = propietario;
        this.telefono    = telefono;
    }

    // ── Getters & Setters ──────────────────────────────
    public int    getId()          { return id; }
    public void   setId(int id)    { this.id = id; }

    public String getPlaca()             { return placa; }
    public void   setPlaca(String p)     { this.placa = p; }

    public String getTipo()              { return tipo; }
    public void   setTipo(String t)      { this.tipo = t; }

    public String getPropietario()             { return propietario; }
    public void   setPropietario(String p)     { this.propietario = p; }

    public String getTelefono()               { return telefono; }
    public void   setTelefono(String t)       { this.telefono = t; }

    /** Serialización JSON manual — educativa */
    public String toJson() {
        return String.format(
            "{\"id\":%d,\"placa\":\"%s\",\"tipo\":\"%s\",\"propietario\":\"%s\",\"telefono\":\"%s\"}",
            id,
            escape(placa),
            escape(tipo),
            escape(propietario),
            escape(telefono == null ? "" : telefono)
        );
    }

    /** Escapa caracteres especiales en cadenas JSON */
    private static String escape(String s) {
        if (s == null) return "";
        return s.replace("\\", "\\\\")
                .replace("\"", "\\\"")
                .replace("\n", "\\n")
                .replace("\r", "\\r")
                .replace("\t", "\\t");
    }
}
