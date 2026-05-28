package model;

/**
 * Entidad Registro de entrada/salida.
 * Relación: un Registro pertenece a un Vehículo.
 */
public class Registro {

    private int      id;
    private Vehiculo vehiculo;
    private String   entrada;   // ISO datetime
    private String   salida;    // null si aún ACTIVO
    private double   tarifa;
    private String   estado;    // ACTIVO | FINALIZADO

    public Registro() {}

    // ── Getters & Setters ──────────────────────────────
    public int      getId()              { return id; }
    public void     setId(int id)        { this.id = id; }

    public Vehiculo getVehiculo()              { return vehiculo; }
    public void     setVehiculo(Vehiculo v)    { this.vehiculo = v; }

    public String   getEntrada()              { return entrada; }
    public void     setEntrada(String e)      { this.entrada = e; }

    public String   getSalida()               { return salida; }
    public void     setSalida(String s)       { this.salida = s; }

    public double   getTarifa()               { return tarifa; }
    public void     setTarifa(double t)       { this.tarifa = t; }

    public String   getEstado()               { return estado; }
    public void     setEstado(String e)       { this.estado = e; }

    /** Serialización JSON completa incluyendo el vehículo anidado */
    public String toJson() {
        String vehiculoJson = vehiculo != null ? vehiculo.toJson() : "null";
        String salidaJson   = salida   != null ? "\"" + salida + "\"" : "null";

        return String.format(
            "{\"id\":%d,\"vehiculo\":%s,\"entrada\":\"%s\",\"salida\":%s,\"tarifa\":%.2f,\"estado\":\"%s\"}",
            id, vehiculoJson, entrada, salidaJson, tarifa, estado
        );
    }
}
