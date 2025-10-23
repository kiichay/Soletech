"use client"

import { useState, useEffect } from "react"
import { View, Text, StyleSheet, FlatList, TouchableOpacity } from "react-native"

export default function OrdersScreen() {
  const [orders, setOrders] = useState([])

  useEffect(() => {
    loadOrders()
  }, [])

  const loadOrders = async () => {
    try {
      setOrders([])
    } catch (error) {
      console.error("Error loading orders:", error)
    }
  }

  const getStatusColor = (status:string) => {
    switch (status) {
      case "Pending":
        return "#ffc107"
      case "Shipped":
        return "#17a2b8"
      case "Delivered":
        return "#28a745"
      default:
        return "#666"
    }
  }

  const renderOrder = ({ item }: { item: any }) => (
    <TouchableOpacity style={styles.orderCard}>
      <View style={styles.orderHeader}>
        <View>
          <Text style={styles.orderId}>{item.id}</Text>
          <Text style={styles.customerName}>{item.customer}</Text>
        </View>
        <View style={[styles.statusBadge, { backgroundColor: getStatusColor(item.status) }]}>
          <Text style={styles.statusText}>{item.status}</Text>
        </View>
      </View>
      <View style={styles.orderFooter}>
        <Text style={styles.amount}>{item.amount}</Text>
        <Text style={styles.date}>{item.date}</Text>
      </View>
    </TouchableOpacity>
  )

  return (
    <View style={styles.container}>
      <View style={styles.header}>
        <Text style={styles.headerTitle}>Orders</Text>
      </View>

      <FlatList
        data={orders}
        renderItem={renderOrder}
        keyExtractor={(item) => item.id}
        contentContainerStyle={styles.listContent}
        scrollEnabled={false}
        ListEmptyComponent={
          <View style={styles.emptyContainer}>
            <Text style={styles.emptyText}>No orders</Text>
          </View>
        }
      />
    </View>
  )
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "#c4a079",
    padding: 16,
  },
  header: {
    marginBottom: 16,
    backgroundColor: "#e9e5e0",
    padding: 16,
    borderRadius: 12,
  },
  headerTitle: {
    fontSize: 24,
    fontWeight: "bold",
    color: "#5d4e37",
  },
  listContent: {
    gap: 12,
  },
  orderCard: {
    backgroundColor: "#fff8ef",
    borderRadius: 12,
    padding: 16,
    borderWidth: 1,
    borderColor: "#deb887",
  },
  orderHeader: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "flex-start",
    marginBottom: 12,
  },
  orderId: {
    fontSize: 14,
    fontWeight: "bold",
    color: "#8b4513",
  },
  customerName: {
    fontSize: 14,
    color: "#333",
    marginTop: 4,
  },
  statusBadge: {
    paddingVertical: 6,
    paddingHorizontal: 12,
    borderRadius: 6,
  },
  statusText: {
    fontSize: 12,
    fontWeight: "600",
    color: "#fff",
  },
  orderFooter: {
    flexDirection: "row",
    justifyContent: "space-between",
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: "#deb887",
  },
  amount: {
    fontSize: 16,
    fontWeight: "bold",
    color: "#8b4513",
  },
  date: {
    fontSize: 12,
    color: "#999",
  },
  emptyContainer: {
    backgroundColor: "#fff8ef",
    borderRadius: 12,
    padding: 32,
    marginTop: 16,
    borderWidth: 1,
    borderColor: "#deb887",
    alignItems: "center",
    justifyContent: "center",
  },
  emptyText: {
    fontSize: 16,
    color: "#999",
    textAlign: "center",
  },
})
