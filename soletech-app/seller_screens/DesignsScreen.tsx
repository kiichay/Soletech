"use client"

import React, { useState } from "react"
import { View, Text, StyleSheet, Alert } from "react-native"

export default function DesignsScreen() {
  const [userPlan] = useState("Free")

  React.useEffect(() => {
    if (userPlan === "Free") {
      Alert.alert("Premium Feature", "Upgrade to Premium or Enterprise to access Designs", [{ text: "OK" }])
    }
  }, [userPlan])

  return (
    <View style={styles.container}>
      <Text style={styles.title}>Designs</Text>
      <Text style={styles.placeholder}>
        {userPlan === "Free" ? "This feature is locked. Upgrade your plan." : "Design tools coming soon"}
      </Text>
    </View>
  )
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "#c4a079",
    justifyContent: "center",
    alignItems: "center",
    padding: 16,
  },
  title: {
    fontSize: 24,
    fontWeight: "bold",
    color: "#5d4e37",
    marginBottom: 16,
  },
  placeholder: {
    fontSize: 16,
    color: "#8b4513",
    textAlign: "center",
  },
})
