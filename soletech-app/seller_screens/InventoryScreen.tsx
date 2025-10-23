"use client"

import { useState, useEffect } from "react"
import { View, Text, StyleSheet, TouchableOpacity, FlatList } from "react-native"
import { Ionicons } from "@expo/vector-icons"
import { getInventory } from "../utils/api" // <-- make sure you have this API

export default function InventoryScreen() {
  const [inventoryItems, setInventoryItems] = useState<any[]>([])

  useEffect(() => {
    loadInventory()
  }, [])

  const loadInventory = async () => {
    try {
      const res = await getInventory()
      setInventoryItems(res.items || []) // <-- adjust according to your API
    } catch (error) {
      console.error("Error loading inventory:", error)
    }
  }

  const getStatusColor = (status: string) => {
    switch (status) {
      case "In Stock":
        return "#28a745"
      case "Low Stock":
        return "#ffc107"
      case "Out of Stock":
        return "#dc3545"
      default:
        return "#666"
    }
  }

  const renderItem = ({ item }: { item: any }) => (
    <View style={styles.inventoryItem}>
      <View style={styles.itemInfo}>
        <Text style={styles.itemName}>{item.shoe_name || item.name}</Text>
        <Text style={styles.itemSku}>SKU: {item.shoe_id || item.sku}</Text>
      </View>
      <View style={styles.itemStats}>
        <Text style={styles.quantity}>{item.shoe_stock || item.quantity}</Text>
        <View style={[styles.statusBadge, { backgroundColor: getStatusColor(item.status || "In Stock") }]}>
          <Text style={styles.statusText}>{item.status || "In Stock"}</Text>
        </View>
      </View>
    </View>
  )

  return (
    <View style={styles.container}>
      <View style={styles.header}>
        <Text style={styles.headerTitle}>Inventory</Text>
        <TouchableOpacity style={styles.addButton}>
          <Ionicons name="add" size={24} color="#fff" />
        </TouchableOpacity>
      </View>

      <FlatList
        data={inventoryItems}
        renderItem={renderItem}
        keyExtractor={(item) => (item.shoe_id || item.id).toString()} // <-- fix for Line 22
        contentContainerStyle={styles.listContent}
        ListEmptyComponent={
          <View style={styles.emptyContainer}>
            <Text style={styles.emptyText}>No inventory items</Text>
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
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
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
  addButton: {
    backgroundColor: "#deb887",
    width: 44,
    height: 44,
    borderRadius: 22,
    justifyContent: "center",
    alignItems: "center",
  },
  listContent: {
    gap: 12,
  },
  inventoryItem: {
    backgroundColor: "#fff8ef",
    borderRadius: 12,
    padding: 16,
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    borderWidth: 1,
    borderColor: "#deb887",
  },
  itemInfo: {
    flex: 1,
  },
  itemName: {
    fontSize: 16,
    fontWeight: "600",
    color: "#333",
  },
  itemSku: {
    fontSize: 12,
    color: "#666",
    marginTop: 4,
  },
  itemStats: {
    alignItems: "flex-end",
    gap: 8,
  },
  quantity: {
    fontSize: 18,
    fontWeight: "bold",
    color: "#8b4513",
  },
  statusBadge: {
    paddingVertical: 4,
    paddingHorizontal: 8,
    borderRadius: 6,
  },
  statusText: {
    fontSize: 11,
    fontWeight: "600",
    color: "#fff",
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
