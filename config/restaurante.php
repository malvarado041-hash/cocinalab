<?php
return ['areas'=>[
    ['titulo'=>'Fichas de recetas','ruta'=>'admin.menu.fichas','roles'=>['cocinero','capitan']],
    ['titulo'=>'Mis tareas','ruta'=>'admin.tareas.index','roles'=>['mesero','cocinero','capitan','cajero','almacen'],'ocultar_menu'=>['sistemas']],
    ['titulo'=>'Puesta en marcha','ruta'=>'admin.puesta-marcha','roles'=>[],'ocultar_menu'=>['sistemas']],
    ['titulo'=>'Movimientos y lotes','ruta'=>'admin.movimientos.index','roles'=>['almacen'],'ocultar_menu'=>['sistemas']],
    ['titulo'=>'Ventas y costos','ruta'=>'admin.reportes.ventas','roles'=>[]],
    ['titulo'=>'Salón y reservas','ruta'=>'admin.salon.index','roles'=>['mesero','capitan','cajero']],
    ['titulo'=>'Menú y producción','ruta'=>'admin.menu.index','roles'=>['cocinero','capitan'],'ocultar_menu'=>['sistemas']],
    ['titulo'=>'Compras','ruta'=>'admin.compras.index','roles'=>['almacen'],'ocultar_menu'=>['sistemas']],
    ['titulo'=>'Inventario por área','ruta'=>'admin.existencias.index','roles'=>['almacen'],'ocultar_menu'=>['sistemas']],
    ['titulo'=>'Administración de caja','ruta'=>'admin.finanzas.index','roles'=>['cajero'],'ocultar_menu'=>['sistemas']],
    ['titulo'=>'Personal y turnos','ruta'=>'admin.personal.index','roles'=>['mesero','cocinero','capitan','cajero','almacen'],'ocultar_menu'=>['sistemas']],
    ['titulo'=>'Limpieza y mantenimiento','ruta'=>'admin.mantenimiento.index','roles'=>['capitan','cocinero','almacen'],'ocultar_menu'=>['sistemas']],
    ['titulo'=>'Clientes y entregas','ruta'=>'admin.clientes.index','roles'=>['mesero','capitan','cajero'],'ocultar_menu'=>['sistemas']],
    ['titulo'=>'Gerencia','ruta'=>'admin.gerencia.index','roles'=>[]],
]];
